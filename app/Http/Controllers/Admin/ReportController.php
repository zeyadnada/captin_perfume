<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReportType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportFilterRequest;
use App\Services\AnalyticsService;
use App\Support\ReportPeriod;
use App\Support\XlsxWriter;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Shows admin reports as tables and exports the same data to Excel.
 */
class ReportController extends Controller
{
    private const PER_PAGE = 50;

    // Laravel's container injects AnalyticsService once for both actions.
    public function __construct(private readonly AnalyticsService $analytics) {}

    public function index(ReportFilterRequest $request): View
    {
        // ReportFilterRequest has already checked reports.view and validated the filters.
        $type = $request->reportType();
        $period = $request->period();

        $sections = $this->sections($type, $period);

        foreach ($sections as $index => $section) {
            // Each table gets its own query parameter (page, page2) so the
            // categories and brands tables can be paged independently.
            $pageName = $index === 0 ? 'page' : 'page'.($index + 1);
            $page = LengthAwarePaginator::resolveCurrentPage($pageName);

            // The rows are already a PHP array, so paginate them by hand.
            // Only the visible rows are sliced; totals still cover every row.
            // withQueryString() keeps the report type and dates on the links.
            $sections[$index]['rows'] = (new LengthAwarePaginator(
                array_slice($section['rows'], ($page - 1) * self::PER_PAGE, self::PER_PAGE),
                count($section['rows']),
                self::PER_PAGE,
                $page,
                ['path' => route('admin.reports.index'), 'pageName' => $pageName],
            ))->withQueryString();
        }

        return view('admin.reports.index', [
            'type' => $type,
            'types' => ReportType::cases(),
            'period' => $period,
            'sections' => $sections,
        ]);
    }

    public function export(ReportFilterRequest $request): BinaryFileResponse
    {
        $type = $request->reportType();
        $period = $request->period();

        // Inventory is a snapshot, so its file name uses today's date.
        $suffix = $type->usesPeriod()
            ? $period->start->toDateString().'_'.$period->end->toDateString()
            : now()->toDateString();

        // Arabic workbooks open with the columns running right to left.
        $workbook = new XlsxWriter(config('app.available_locales.'.app()->getLocale().'.dir') === 'rtl');

        // Export uses the full, unpaginated rows. Each section becomes its own sheet.
        foreach ($this->sections($type, $period) as $section) {
            $columns = array_keys($section['columns']);
            // Turn a keyed row into a plain list that follows the column order.
            $cells = fn (array $row): array => array_map(fn (string $column) => $row[$column] ?? null, $columns);

            $workbook->addSheet(
                $section['title'],
                array_map(fn (string $column): string => __('admin.reports.columns.'.$column), $columns),
                array_values($section['columns']),
                array_map($cells, $section['rows']),
                $section['totals'] === null ? null : $cells($section['totals']),
                // Positions of the money columns to highlight in green.
                array_keys(array_intersect($columns, ['revenue', 'sales'])),
            );
        }

        // The workbook is a temporary file that is deleted after the download.
        return response()->download($workbook->save(), "{$type->value}-report-{$suffix}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /**
     * Describe a report as one or more tables shared by the page and the export.
     *
     * Each column maps its key to a format: text, int, or money.
     *
     * @return list<array{title: string, columns: array<string, string>, rows: list<array<string, mixed>>, totals: array<string, mixed>|null}>
     */
    private function sections(ReportType $type, ReportPeriod $period): array
    {
        $title = __('admin.reports.types.'.$type->value);
        // Products, categories, and brands all show the same two measures.
        $itemColumns = ['units' => 'int', 'sales' => 'money'];

        $sections = match ($type) {
            ReportType::Sales => [[
                'title' => $title,
                'columns' => ['period' => 'text', 'orders' => 'int', 'subtotal' => 'money', 'discounts' => 'money', 'revenue' => 'money'],
                'rows' => array_map(fn (array $row): array => ['period' => $row['key'], ...$row], $this->analytics->salesOverTime($period)),
            ]],
            ReportType::Products => [[
                'title' => $title,
                'columns' => ['product' => 'text', ...$itemColumns],
                'rows' => $this->rename($this->analytics->productSales($period), 'product'),
            ]],
            ReportType::CategoriesBrands => [
                [
                    'title' => __('admin.nav.categories'),
                    'columns' => ['category' => 'text', ...$itemColumns],
                    'rows' => $this->rename($this->analytics->categorySales($period), 'category'),
                ],
                [
                    'title' => __('admin.nav.brands'),
                    'columns' => ['brand' => 'text', ...$itemColumns],
                    'rows' => $this->rename($this->analytics->brandSales($period), 'brand'),
                ],
            ],
            ReportType::Customers => [[
                'title' => $title,
                'columns' => ['customer' => 'text', 'email' => 'text', 'orders' => 'int', 'revenue' => 'money'],
                'rows' => $this->rename($this->analytics->customerSales($period), 'customer'),
            ]],
            ReportType::Coupons => [[
                'title' => $title,
                'columns' => ['code' => 'text', 'uses' => 'int', 'discounts' => 'money', 'revenue' => 'money'],
                'rows' => $this->analytics->couponUsage($period),
            ]],
            ReportType::Inventory => [[
                'title' => $title,
                'columns' => [
                    'product' => 'text', 'variant' => 'text', 'sku' => 'text',
                    'quantity' => 'int', 'reserved' => 'int', 'available' => 'int', 'threshold' => 'int', 'status' => 'text',
                ],
                'rows' => array_map(fn (array $row): array => [
                    ...$row,
                    'status' => __($row['low'] ? 'admin.inventory.low_stock' : 'admin.inventory.in_stock'),
                ], $this->analytics->inventory()),
            ]],
        };

        foreach ($sections as $index => $section) {
            $sections[$index]['totals'] = $this->totals($section['columns'], $section['rows']);
        }

        return $sections;
    }

    /**
     * Sum every numeric column, or return null when the report is empty.
     *
     * @param  array<string, string>  $columns
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>|null
     */
    private function totals(array $columns, array $rows): ?array
    {
        if ($rows === []) {
            return null;
        }

        // The first column holds the "Total" label.
        $totals = [array_key_first($columns) => __('admin.reports.total')];

        foreach ($columns as $column => $format) {
            // Adding up per-variant thresholds has no useful meaning.
            if ($format === 'text' || $column === 'threshold') {
                continue;
            }

            $sum = array_sum(array_column($rows, $column));
            // Rounding removes tiny floating-point errors from adding decimals.
            $totals[$column] = $format === 'money' ? round((float) $sum, 2) : (int) $sum;
        }

        return $totals;
    }

    /**
     * Copy the generic "name" value under a report-specific column key.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function rename(array $rows, string $key): array
    {
        return array_map(fn (array $row): array => [$key => $row['name'], ...$row], $rows);
    }
}
