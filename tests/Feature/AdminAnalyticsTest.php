<?php

use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Enums\ReportType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Support\ReportPeriod;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-06-15 12:00:00'));
    $this->analytics = app(AnalyticsService::class);
});

function analyticsOrder(float $total, array $attributes = []): Order
{
    return Order::factory()->create(array_merge([
        'subtotal' => $total,
        'total' => $total,
        'placed_at' => now(),
    ], $attributes));
}

/**
 * Read every sheet of an exported workbook into rows of cell values.
 */
function exportedSheets($response): array
{
    $path = $response->baseResponse->getFile()->getPathname();
    $zip = new ZipArchive;
    $zip->open($path);

    $sheets = [];
    for ($index = 1; ($xml = $zip->getFromName("xl/worksheets/sheet{$index}.xml")) !== false; $index++) {
        $sheet = simplexml_load_string($xml);
        $rows = [];

        foreach ($sheet->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $cell) {
                expect(isset($cell->f))->toBeFalse();
                $cells[] = (string) ($cell->is->t ?? $cell->v ?? '');
            }
            $rows[] = $cells;
        }

        expect((string) $sheet->sheetData->row[0]->c[0]['s'])->toBe('1');

        foreach ($sheet->sheetData->row[0]->c as $cell) {
            $highlighted = in_array((string) $cell->is->t, ['Revenue', 'Sales'], true);
            expect((string) $cell['s'])->toBe($highlighted ? '6' : '1');
        }
        $sheets[] = $rows;
    }

    expect($zip->getFromName('xl/styles.xml'))->toContain('FF4272D7');
    $zip->close();
    @unlink($path);

    return $sheets;
}

it('shows dashboard analytics to staff with reports access', function () {
    actingAsAdmin();
    $order = analyticsOrder(120);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('analytics-sales')
        ->assertSee($order->order_number)
        ->assertSee(route('admin.reports.index'));
});

it('hides analytics and forbids reports without reports.view', function () {
    actingAsAdminWithout(Permission::ReportsView);
    analyticsOrder(120);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee(__('admin.dashboard.no_analytics'))
        ->assertDontSee('analytics-sales')
        ->assertDontSee(route('admin.reports.index'));

    $this->get(route('admin.reports.index'))->assertForbidden();
    $this->get(route('admin.reports.export'))->assertForbidden();
});

it('hides dashboard lists the user cannot access', function () {
    actingAsAdminWithout(Permission::OrdersView, Permission::InventoryView);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertDontSee('recent-orders-title')
        ->assertDontSee('low-stock-title');
});

it('falls back to the default dashboard period for an unknown preset', function () {
    actingAsAdmin();

    $this->get(route('admin.dashboard', ['period' => 'forever']))
        ->assertOk()
        ->assertViewHas('period', fn (ReportPeriod $period) => $period->preset === '30d');
});

it('excludes cancelled orders from revenue but keeps them in the status chart', function () {
    $variant = createCheckoutCatalogVariant();
    $kept = analyticsOrder(80);
    $cancelled = analyticsOrder(160, ['status' => OrderStatus::Cancelled]);
    OrderItem::factory()->forVariant($variant, 1)->create(['order_id' => $kept->id]);
    OrderItem::factory()->forVariant($variant, 2)->create(['order_id' => $cancelled->id]);

    $period = ReportPeriod::fromPreset('7d');
    $summary = $this->analytics->summary($period);

    expect($summary['revenue']['value'])->toBe(80.0)
        ->and($summary['orders']['value'])->toBe(1)
        ->and($summary['average_order_value']['value'])->toBe(80.0)
        ->and($this->analytics->productSales($period)[0]['units'])->toBe(1)
        ->and($this->analytics->ordersByStatus($period)['cancelled'])->toBe(1);
});

it('compares the current period with the previous one', function () {
    analyticsOrder(100, ['placed_at' => now()->subDays(8)]);
    analyticsOrder(150);
    User::factory()->create(['created_at' => now()->subDays(2)]);
    actingAsAdmin();

    $summary = $this->analytics->summary(ReportPeriod::fromPreset('7d'));

    expect($summary['revenue']['previous'])->toBe(100.0)
        ->and($summary['revenue']['change'])->toBe(50.0)
        ->and($summary['orders']['change'])->toBe(0.0)
        ->and($summary['new_customers']['value'])->toBe(1)
        ->and($summary['new_customers']['change'])->toBeNull();
});

it('fills empty days with zero and groups long periods by month', function () {
    analyticsOrder(40, ['placed_at' => now()->subDays(2)]);

    $daily = $this->analytics->salesOverTime(ReportPeriod::fromPreset('7d'));
    $monthly = $this->analytics->salesOverTime(ReportPeriod::fromPreset('90d'));

    expect($daily)->toHaveCount(7)
        ->and($daily[0]['revenue'])->toBe(0.0)
        ->and($daily[4]['revenue'])->toBe(40.0)
        ->and(array_column($monthly, 'key'))->toBe(['2026-03', '2026-04', '2026-05', '2026-06'])
        ->and($monthly[3]['orders'])->toBe(1);
});

it('filters reports by a custom date range including the last day', function () {
    actingAsAdmin();
    analyticsOrder(30, ['placed_at' => '2026-05-10 23:59:59']);
    analyticsOrder(70, ['placed_at' => '2026-05-11 00:00:00']);

    $this->get(route('admin.reports.index', ['period' => 'custom', 'from' => '2026-05-01', 'to' => '2026-05-10']))
        ->assertOk()
        ->assertViewHas('sections', function (array $sections) {
            $rows = $sections[0]['rows']->items();

            return count($rows) === 10 && array_sum(array_column($rows, 'revenue')) === 30.0;
        });
});

it('rejects invalid report filters', function (array $query, string $field) {
    actingAsAdmin();

    $this->get(route('admin.reports.index', $query))
        ->assertRedirect(route('admin.reports.index'))
        ->assertSessionHasErrors($field);
})->with([
    'unknown report' => [['report' => 'profit'], 'report'],
    'unknown period' => [['period' => 'forever'], 'period'],
    'missing end' => [['period' => 'custom', 'from' => '2026-05-01'], 'to'],
    'reversed range' => [['period' => 'custom', 'from' => '2026-05-10', 'to' => '2026-05-01'], 'to'],
    'range too long' => [['period' => 'custom', 'from' => '2025-01-01', 'to' => '2026-01-02'], 'to'],
]);

it('keeps soft-deleted catalog items and labels missing ones', function () {
    $variant = createCheckoutCatalogVariant(['category_name' => 'Woody', 'brand_name' => 'Maison']);
    $order = analyticsOrder(100);
    OrderItem::factory()->forVariant($variant)->create(['order_id' => $order->id]);
    OrderItem::factory()->create(['order_id' => $order->id, 'product_name' => 'Gone Perfume', 'quantity' => 1, 'line_total' => 20]);

    $variant->product->category->delete();
    $variant->product->delete();

    $period = ReportPeriod::fromPreset();

    expect(array_column($this->analytics->productSales($period), 'name'))->toBe(['Checkout Perfume', 'Gone Perfume'])
        ->and(array_column($this->analytics->categorySales($period), 'name'))->toBe(['Woody', __('admin.reports.uncategorized')])
        ->and(array_column($this->analytics->brandSales($period), 'name'))->toBe(['Maison', __('admin.reports.no_brand')]);
});

it('groups remaining categories as other', function () {
    $order = analyticsOrder(700);

    foreach (range(1, 7) as $index) {
        $variant = createCheckoutCatalogVariant(['category_name' => "Category {$index}"], ['price' => $index * 10]);
        OrderItem::factory()->forVariant($variant)->create(['order_id' => $order->id]);
    }

    $categories = $this->analytics->topCategorySales(ReportPeriod::fromPreset());

    expect($categories)->toHaveCount(6)
        ->and($categories[0]['name'])->toBe('Category 7')
        ->and($categories[5])->toBe(['name' => __('admin.reports.other'), 'units' => 2, 'sales' => 30.0]);
});

it('groups customers by email and summarizes coupons', function () {
    analyticsOrder(90, ['email' => 'Guest@example.com', 'subtotal' => 100, 'coupon_code' => 'SAVE10', 'discount_amount' => 10]);
    analyticsOrder(50, ['email' => 'guest@example.com', 'first_name' => 'Lina', 'last_name' => 'Ali']);

    $period = ReportPeriod::fromPreset();

    expect($this->analytics->customerSales($period))->toBe([
        ['name' => 'Lina Ali', 'email' => 'guest@example.com', 'orders' => 2, 'revenue' => 140.0],
    ])->and($this->analytics->couponUsage($period))->toBe([
        ['code' => 'SAVE10', 'uses' => 1, 'discounts' => 10.0, 'revenue' => 90.0],
    ]);
});

it('reports current inventory and low stock', function () {
    createCheckoutCatalogVariant(['name' => 'Plenty']);
    createCheckoutCatalogVariant(['name' => 'Scarce'], [], ['quantity' => 3, 'reserved_quantity' => 2, 'low_stock_threshold' => 1]);

    $inventory = collect($this->analytics->inventory())->keyBy('product');
    $low = $this->analytics->lowStock();

    expect($inventory['Plenty']['low'])->toBeFalse()
        ->and($inventory['Scarce']['available'])->toBe(1)
        ->and($inventory['Scarce']['low'])->toBeTrue()
        ->and(array_column($low, 'product'))->toBe(['Scarce']);
});

it('renders and exports every report type', function (ReportType $type) {
    actingAsAdmin();
    $variant = createCheckoutCatalogVariant();
    $order = analyticsOrder(80, ['coupon_code' => 'WELCOME']);
    OrderItem::factory()->forVariant($variant)->create(['order_id' => $order->id]);

    $this->get(route('admin.reports.index', ['report' => $type->value]))
        ->assertOk()
        ->assertSee(__('admin.reports.notes.'.$type->value))
        ->assertDontSee(__('admin.reports.empty'));

    $sheets = exportedSheets($this->get(route('admin.reports.export', ['report' => $type->value]))->assertOk());

    expect($sheets)->toHaveCount($type === ReportType::CategoriesBrands ? 2 : 1);

    foreach ($sheets as $rows) {
        expect(count($rows))->toBeGreaterThan(2)
            ->and(end($rows)[0])->toBe('Total');
    }
})->with(ReportType::cases());

it('exports the filtered report as a styled workbook with totals', function () {
    actingAsAdmin();
    analyticsOrder(25, ['first_name' => '=HYPERLINK("x")', 'last_name' => 'Test', 'email' => 'a@example.com']);
    analyticsOrder(99, ['email' => 'old@example.com', 'placed_at' => now()->subDays(20)]);

    $response = $this->get(route('admin.reports.export', ['report' => 'customers', 'period' => '7d']))
        ->assertDownload('customers-report-2026-06-09_2026-06-15.xlsx');

    expect(exportedSheets($response)[0])->toBe([
        ['Customer', 'Email', 'Orders', 'Revenue'],
        ['=HYPERLINK("x") Test', 'a@example.com', '1', '25'],
        ['Total', '', '1', '25'],
    ]);
});

it('totals every page of a report', function () {
    actingAsAdmin();
    analyticsOrder(100, ['placed_at' => now()->subDays(50), 'subtotal' => 120, 'discount_amount' => 20]);
    analyticsOrder(50);

    $response = $this->get(route('admin.reports.index', ['period' => 'custom', 'from' => '2026-04-20', 'to' => '2026-06-15']))
        ->assertOk()
        ->assertSee('<tfoot>', false);

    $section = $response->viewData('sections')[0];

    expect($section['rows']->hasPages())->toBeTrue()
        ->and($section['totals'])->toBe([
            'period' => 'Total',
            'orders' => 2,
            'subtotal' => 170.0,
            'discounts' => 20.0,
            'revenue' => 150.0,
        ]);

    $rows = exportedSheets($this->get(route('admin.reports.export', ['period' => 'custom', 'from' => '2026-04-20', 'to' => '2026-06-15', 'page' => 2])))[0];

    // Header + 57 days + totals.
    expect($rows)->toHaveCount(59);
});

it('renders analytics in arabic', function () {
    actingAsAdmin();
    analyticsOrder(50);

    $this->withSession(['locale' => 'ar'])
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee(__('admin.dashboard.charts.sales', [], 'ar'));

    $this->get(route('admin.reports.index'))
        ->assertOk()
        ->assertSee(__('admin.reports.export', [], 'ar'));
});
