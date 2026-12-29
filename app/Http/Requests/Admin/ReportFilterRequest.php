<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Enums\ReportType;
use App\Support\ReportPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Authorizes and validates the filters for the reports page and its export.
 */
class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        // There is no Report model, so check the Spatie permission directly.
        return $this->user()?->can(Permission::ReportsView->value) ?? false;
    }

    protected function prepareForValidation(): void
    {
        // A URL with only from/to dates is treated as a custom range.
        if (! $this->filled('period') && ($this->filled('from') || $this->filled('to'))) {
            $this->merge(['period' => ReportPeriod::CUSTOM]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        // 'exclude' drops from/to unless a custom range is selected, because
        // the filter form still submits those hidden inputs with presets.
        $dateRules = $this->input('period') === ReportPeriod::CUSTOM
            ? ['required', 'date_format:Y-m-d']
            : ['exclude'];

        return [
            'report' => ['nullable', Rule::enum(ReportType::class)],
            'period' => ['nullable', Rule::in([...ReportPeriod::PRESETS, ReportPeriod::CUSTOM])],
            'from' => $dateRules,
            'to' => $this->input('period') === ReportPeriod::CUSTOM
                ? [...$dateRules, 'after_or_equal:from']
                : $dateRules,
        ];
    }

    public function withValidator(Validator $validator): void
    {
        // after() runs once the basic rules have been checked.
        $validator->after(function (Validator $validator): void {
            // Only parse dates that already passed validation.
            if ($validator->errors()->isNotEmpty() || $this->input('period') !== ReportPeriod::CUSTOM) {
                return;
            }

            $period = ReportPeriod::custom($this->input('from'), $this->input('to'));

            if ($period->days() > ReportPeriod::MAX_DAYS) {
                $validator->errors()->add('to', __('admin.validation.report_range_too_long', ['days' => ReportPeriod::MAX_DAYS]));
            }
        });
    }

    /**
     * Translated field names for validation messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'report' => __('admin.reports.report'),
            'period' => __('admin.reports.period'),
            'from' => __('admin.reports.from'),
            'to' => __('admin.reports.to'),
        ];
    }

    /**
     * Build the selected period, defaulting to the last 30 days.
     */
    public function period(): ReportPeriod
    {
        if ($this->validated('period') === ReportPeriod::CUSTOM) {
            return ReportPeriod::custom($this->validated('from'), $this->validated('to'));
        }

        return ReportPeriod::fromPreset($this->validated('period'));
    }

    /**
     * The selected report, defaulting to sales.
     */
    public function reportType(): ReportType
    {
        return ReportType::tryFrom((string) $this->validated('report')) ?? ReportType::Sales;
    }

    protected function getRedirectUrl(): string
    {
        // A fixed target avoids redirecting back to the same invalid query string.
        $type = ReportType::tryFrom(is_string($this->input('report')) ? $this->input('report') : '');

        return route('admin.reports.index', $type ? ['report' => $type->value] : []);
    }
}
