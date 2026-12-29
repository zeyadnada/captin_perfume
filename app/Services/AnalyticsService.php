<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\ReportPeriod;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Read-only aggregates shared by the admin dashboard and reports.
 *
 * Catalog joins use the query builder on purpose: Eloquent would hide
 * soft-deleted products, categories, and brands from historical sales.
 */
class AnalyticsService
{
    /**
     * Dashboard KPIs compared with the previous period of the same length.
     *
     * @return array<string, array{value: float|int, previous: float|int, change: float|null}>
     */
    public function summary(ReportPeriod $period): array
    {
        $current = $this->totals($period);
        $previous = $this->totals($period->previous());
        $summary = [];

        foreach ($current as $metric => $value) {
            $before = $previous[$metric];

            $summary[$metric] = [
                'value' => $value,
                'previous' => $before,
                // A percentage change from zero is undefined, so return null.
                'change' => $before > 0 ? round(($value - $before) / $before * 100, 1) : null,
            ];
        }

        return $summary;
    }

    /**
     * Sales per day or month, with zeros for periods that had no orders.
     *
     * @return list<array{key: string, label: string, orders: int, subtotal: float, discounts: float, revenue: float}>
     */
    public function salesOverTime(ReportPeriod $period): array
    {
        // DATE() works on both MySQL and the SQLite test database.
        // Months are rolled up in PHP from these daily totals.
        $days = $this->sales($period)
            ->selectRaw('DATE(orders.placed_at) as day')
            ->selectRaw('COUNT(*) as orders')
            ->selectRaw('SUM(orders.subtotal) as subtotal')
            ->selectRaw('SUM(orders.discount_amount) as discounts')
            ->selectRaw('SUM(orders.total) as revenue')
            ->groupByRaw('DATE(orders.placed_at)')
            ->get();

        $rows = [];

        // Create every bucket first so gaps in sales still appear.
        foreach ($period->buckets() as $key => $label) {
            $rows[$key] = ['key' => $key, 'label' => $label, 'orders' => 0, 'subtotal' => 0.0, 'discounts' => 0.0, 'revenue' => 0.0];
        }

        foreach ($days as $day) {
            $key = $period->bucketKey((string) $day->day);
            $rows[$key]['orders'] += (int) $day->orders;
            $rows[$key]['subtotal'] += (float) $day->subtotal;
            $rows[$key]['discounts'] += (float) $day->discounts;
            $rows[$key]['revenue'] += (float) $day->revenue;
        }

        return array_values(array_map(fn (array $row): array => [
            ...$row,
            'subtotal' => round($row['subtotal'], 2),
            'discounts' => round($row['discounts'], 2),
            'revenue' => round($row['revenue'], 2),
        ], $rows));
    }

    /**
     * @return array<string, int> status value => order count, including cancelled
     */
    public function ordersByStatus(ReportPeriod $period): array
    {
        $counts = $this->ordersIn($period)
            ->selectRaw('orders.status, COUNT(*) as orders')
            ->groupBy('orders.status')
            ->pluck('orders', 'status');

        $result = [];

        foreach (OrderStatus::cases() as $status) {
            $result[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        return $result;
    }

    /**
     * Products ranked by units sold. Sales are before order-level discounts.
     *
     * @return list<array{name: string, units: int, sales: float}>
     */
    public function productSales(ReportPeriod $period, ?int $limit = null): array
    {
        // Fall back to the name saved on the order item if the product is gone.
        $name = 'COALESCE(products.name, order_items.product_name)';

        return $this->salesItems($period)
            ->selectRaw("{$name} as name")
            ->selectRaw('SUM(order_items.quantity) as units')
            ->selectRaw('SUM(order_items.line_total) as sales')
            ->groupBy('products.id')
            ->groupByRaw($name)
            ->orderByDesc('units')
            ->orderByDesc('sales')
            ->orderBy('name')
            ->when($limit !== null, fn (Builder $query) => $query->limit($limit))
            ->get()
            ->map(fn (object $row): array => $this->itemRow($row, (string) $row->name))
            ->all();
    }

    /**
     * @return list<array{name: string, units: int, sales: float}>
     */
    public function categorySales(ReportPeriod $period): array
    {
        return $this->groupedItemSales($period, 'categories', 'category_id', __('admin.reports.uncategorized'));
    }

    /**
     * @return list<array{name: string, units: int, sales: float}>
     */
    public function brandSales(ReportPeriod $period): array
    {
        return $this->groupedItemSales($period, 'brands', 'brand_id', __('admin.reports.no_brand'));
    }

    /**
     * The top categories, with the remainder combined into "Other".
     *
     * @return list<array{name: string, units: int, sales: float}>
     */
    public function topCategorySales(ReportPeriod $period, int $limit = 5): array
    {
        $categories = $this->categorySales($period);

        // Show one extra category directly instead of a one-item "Other" bar.
        if (count($categories) <= $limit + 1) {
            return $categories;
        }

        $rest = array_slice($categories, $limit);

        return [
            ...array_slice($categories, 0, $limit),
            [
                'name' => __('admin.reports.other'),
                'units' => array_sum(array_column($rest, 'units')),
                'sales' => round(array_sum(array_column($rest, 'sales')), 2),
            ],
        ];
    }

    /**
     * Customers grouped by checkout email, which also includes guests.
     *
     * @return list<array{name: string, email: string, orders: int, revenue: float}>
     */
    public function customerSales(ReportPeriod $period): array
    {
        $customers = $this->sales($period)
            ->selectRaw('LOWER(orders.email) as customer_email')
            ->selectRaw('COUNT(*) as orders')
            ->selectRaw('SUM(orders.total) as revenue')
            ->selectRaw('MAX(orders.id) as latest_id')
            ->groupByRaw('LOWER(orders.email)')
            ->orderByDesc('revenue')
            ->orderBy('customer_email')
            ->get();

        // Use the name from each customer's latest order, loaded in batches.
        $names = $customers->pluck('latest_id')
            ->chunk(500)
            ->flatMap(fn ($ids) => DB::table('orders')->whereIn('id', $ids->all())->get(['id', 'first_name', 'last_name']))
            ->keyBy('id');

        return $customers->map(function (object $row) use ($names): array {
            $latest = $names->get($row->latest_id);

            return [
                'name' => trim($latest->first_name.' '.$latest->last_name),
                'email' => (string) $row->customer_email,
                'orders' => (int) $row->orders,
                'revenue' => round((float) $row->revenue, 2),
            ];
        })->all();
    }

    /**
     * Coupon usage based on the code saved on each order.
     *
     * @return list<array{code: string, uses: int, discounts: float, revenue: float}>
     */
    public function couponUsage(ReportPeriod $period): array
    {
        return $this->sales($period)
            ->whereNotNull('orders.coupon_code')
            ->select('orders.coupon_code')
            ->selectRaw('COUNT(*) as uses')
            ->selectRaw('SUM(orders.discount_amount) as discounts')
            ->selectRaw('SUM(orders.total) as revenue')
            ->groupBy('orders.coupon_code')
            ->orderByDesc('uses')
            ->orderByDesc('revenue')
            ->orderBy('orders.coupon_code')
            ->get()
            ->map(fn (object $row): array => [
                'code' => (string) $row->coupon_code,
                'uses' => (int) $row->uses,
                'discounts' => round((float) $row->discounts, 2),
                'revenue' => round((float) $row->revenue, 2),
            ])
            ->all();
    }

    /**
     * Current stock for every active variant.
     *
     * @return list<array{product: string, variant: string, sku: string, quantity: int, reserved: int, available: int, threshold: int, low: bool}>
     */
    public function inventory(): array
    {
        return $this->inventoryQuery()
            ->orderBy('products.name')
            ->orderBy('product_variants.volume')
            ->get()
            ->map(fn (ProductVariant $variant): array => $this->inventoryRow($variant))
            ->all();
    }

    /**
     * The low-stock variants with the least available stock.
     *
     * @return list<array{product: string, variant: string, sku: string, quantity: int, reserved: int, available: int, threshold: int, low: bool}>
     */
    public function lowStock(int $limit = 5): array
    {
        return $this->inventoryQuery()
            ->where(function (EloquentBuilder $query): void {
                // Addition keeps MySQL from underflowing unsigned columns.
                $query->whereNull('product_variant_stocks.id')
                    ->orWhereRaw('product_variant_stocks.quantity <= product_variant_stocks.reserved_quantity + product_variant_stocks.low_stock_threshold');
            })
            ->orderByRaw('COALESCE(CAST(product_variant_stocks.quantity AS SIGNED) - CAST(product_variant_stocks.reserved_quantity AS SIGNED), 0)')
            ->orderBy('products.name')
            ->limit($limit)
            ->get()
            ->map(fn (ProductVariant $variant): array => $this->inventoryRow($variant))
            ->all();
    }

    /**
     * The latest orders of any status, regardless of the selected period.
     *
     * @return list<array{order_number: string, customer: string, total: float, status: string, placed_at: string}>
     */
    public function recentOrders(int $limit = 5): array
    {
        return Order::query()
            ->latest('placed_at')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (Order $order): array => [
                'order_number' => $order->order_number,
                'customer' => $order->customerName(),
                'total' => (float) $order->total,
                'status' => $order->status->value,
                'placed_at' => ReportPeriod::formatDate($order->placed_at),
            ])
            ->all();
    }

    /**
     * Raw KPI values for one period.
     *
     * @return array<string, float|int>
     */
    private function totals(ReportPeriod $period): array
    {
        $totals = $this->sales($period)
            ->selectRaw('COUNT(*) as orders, COALESCE(SUM(orders.total), 0) as revenue')
            ->first();

        $orders = (int) $totals->orders;
        $revenue = round((float) $totals->revenue, 2);

        // Customers are users without a staff role.
        $customers = User::query()
            ->whereDoesntHave('roles')
            ->where('created_at', '>=', $period->start)
            ->where('created_at', '<', $period->endExclusive())
            ->count();

        return [
            'revenue' => $revenue,
            'orders' => $orders,
            'average_order_value' => $orders > 0 ? round($revenue / $orders, 2) : 0.0,
            'new_customers' => $customers,
        ];
    }

    /**
     * All orders placed during the period, including cancelled ones.
     */
    private function ordersIn(ReportPeriod $period): Builder
    {
        return DB::table('orders')
            ->where('orders.placed_at', '>=', $period->start)
            ->where('orders.placed_at', '<', $period->endExclusive());
    }

    /**
     * Orders that count toward revenue: everything except cancelled orders.
     */
    private function sales(ReportPeriod $period): Builder
    {
        return $this->ordersIn($period)
            ->where('orders.status', '!=', OrderStatus::Cancelled->value);
    }

    /**
     * Line items of revenue orders, joined to their product when it exists.
     */
    private function salesItems(ReportPeriod $period): Builder
    {
        return $this->sales($period)
            ->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id');
    }

    /**
     * Group item sales by a catalog table linked to products.
     *
     * @return list<array{name: string, units: int, sales: float}>
     */
    private function groupedItemSales(ReportPeriod $period, string $table, string $foreignKey, string $fallback): array
    {
        return $this->salesItems($period)
            ->leftJoin($table, "{$table}.id", '=', "products.{$foreignKey}")
            ->select("{$table}.name")
            ->selectRaw('SUM(order_items.quantity) as units')
            ->selectRaw('SUM(order_items.line_total) as sales')
            ->groupBy("{$table}.id", "{$table}.name")
            ->orderByDesc('sales')
            ->orderBy("{$table}.name")
            ->get()
            ->map(fn (object $row): array => $this->itemRow($row, $row->name ?? $fallback))
            ->all();
    }

    /**
     * @return array{name: string, units: int, sales: float}
     */
    private function itemRow(object $row, string $name): array
    {
        return [
            'name' => $name,
            'units' => (int) $row->units,
            'sales' => round((float) $row->sales, 2),
        ];
    }

    /**
     * Active variants of active products, matching the inventory page.
     * One join loads product and stock data and avoids N+1 queries.
     */
    private function inventoryQuery(): EloquentBuilder
    {
        return ProductVariant::query()
            ->select('product_variants.*')
            ->addSelect([
                'products.name as product_name',
                'product_variant_stocks.id as stock_id',
                'product_variant_stocks.quantity as stock_quantity',
                'product_variant_stocks.reserved_quantity as stock_reserved',
                'product_variant_stocks.low_stock_threshold as stock_threshold',
            ])
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->leftJoin('product_variant_stocks', 'product_variant_stocks.product_variant_id', '=', 'product_variants.id')
            ->whereNull('products.deleted_at')
            ->where('products.is_active', true)
            ->where('product_variants.is_active', true);
    }

    /**
     * @return array{product: string, variant: string, sku: string, quantity: int, reserved: int, available: int, threshold: int, low: bool}
     */
    private function inventoryRow(ProductVariant $variant): array
    {
        $quantity = (int) $variant->stock_quantity;
        $reserved = (int) $variant->stock_reserved;
        $threshold = (int) $variant->stock_threshold;
        $available = max(0, $quantity - $reserved);

        return [
            'product' => (string) $variant->product_name,
            'variant' => $variant->display_name,
            'sku' => (string) $variant->sku,
            'quantity' => $quantity,
            'reserved' => $reserved,
            'available' => $available,
            'threshold' => $threshold,
            // A variant without a stock record counts as low stock.
            'low' => $variant->stock_id === null || $available <= $threshold,
        ];
    }
}
