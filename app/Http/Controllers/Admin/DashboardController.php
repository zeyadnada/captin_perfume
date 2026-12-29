<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ProductVariantStock;
use App\Services\AnalyticsService;
use App\Support\ReportPeriod;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AnalyticsService $analytics): View
    {
        $this->authorize(Permission::DashboardView->value);

        $user = $request->user();

        // Staff without reports.view can open the dashboard but see no sales data.
        if (! $user->can(Permission::ReportsView->value)) {
            return view('admin.dashboard', ['summary' => null]);
        }

        // Ignore malformed or unknown presets and use the default period.
        $preset = $request->query('period');
        $period = ReportPeriod::fromPreset(is_string($preset) ? $preset : null);

        $sales = $analytics->salesOverTime($period);
        $statuses = $analytics->ordersByStatus($period);
        $products = $analytics->productSales($period, 5);
        $categories = $analytics->topCategorySales($period);

        return view('admin.dashboard', [
            'period' => $period,
            'summary' => $analytics->summary($period),
            // Shaped for Chart.js: parallel lists of labels and values.
            'charts' => [
                'sales' => [
                    'labels' => array_column($sales, 'label'),
                    'revenue' => array_column($sales, 'revenue'),
                    'orders' => array_column($sales, 'orders'),
                ],
                'statuses' => [
                    'keys' => array_keys($statuses),
                    'labels' => array_map(fn (string $status): string => __('admin.orders.statuses.'.$status), array_keys($statuses)),
                    'values' => array_values($statuses),
                ],
                'products' => [
                    'labels' => array_column($products, 'name'),
                    'values' => array_column($products, 'units'),
                ],
                'categories' => [
                    'labels' => array_column($categories, 'name'),
                    'values' => array_column($categories, 'sales'),
                ],
                // Translated labels for the chart legends and tooltips.
                'text' => [
                    'revenue' => __('admin.reports.columns.revenue'),
                    'orders' => __('admin.reports.columns.orders'),
                    'units' => __('admin.reports.columns.units'),
                    'sales' => __('admin.reports.columns.sales'),
                ],
            ],
            // null hides a list the user is not allowed to see.
            'recentOrders' => $user->can('viewAny', Order::class) ? $analytics->recentOrders() : null,
            'lowStock' => $user->can('viewAny', ProductVariantStock::class) ? $analytics->lowStock() : null,
        ]);
    }
}
