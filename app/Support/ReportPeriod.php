<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * An inclusive range of whole days used by the dashboard and reports.
 *
 * This is a value object: its dates cannot change after it is created.
 */
final class ReportPeriod
{
    public const DEFAULT_PRESET = '30d';

    public const CUSTOM = 'custom';

    public const MAX_DAYS = 366;

    // Longer ranges are grouped by month to keep charts readable.
    public const MAX_DAILY_DAYS = 62;

    /** @var list<string> */
    public const PRESETS = ['7d', '30d', '90d', 'year'];

    public readonly CarbonImmutable $start;

    public readonly CarbonImmutable $end;

    public function __construct(CarbonInterface $start, CarbonInterface $end, public readonly string $preset = self::CUSTOM)
    {
        // CarbonImmutable returns new instances, so date math never mutates these.
        $this->start = CarbonImmutable::instance($start)->startOfDay();
        $this->end = CarbonImmutable::instance($end)->startOfDay();
    }

    /**
     * Create a period ending today. Unknown presets fall back to 30 days.
     */
    public static function fromPreset(?string $preset = null): self
    {
        $preset = in_array($preset, self::PRESETS, true) ? $preset : self::DEFAULT_PRESET;
        $today = CarbonImmutable::today();

        // Today counts as one of the days, so 7 days starts 6 days ago.
        $start = match ($preset) {
            '7d' => $today->subDays(6),
            '90d' => $today->subDays(89),
            'year' => $today->startOfYear(),
            default => $today->subDays(29),
        };

        return new self($start, $today, $preset);
    }

    public static function custom(string $from, string $to): self
    {
        // The leading "!" resets the missing time parts to midnight.
        return new self(
            CarbonImmutable::createFromFormat('!Y-m-d', $from),
            CarbonImmutable::createFromFormat('!Y-m-d', $to),
        );
    }

    public function days(): int
    {
        // round() absorbs daylight-saving shifts, and +1 includes both ends.
        return (int) round($this->start->diffInDays($this->end)) + 1;
    }

    /**
     * The first moment after the period, used as an exclusive upper bound.
     */
    public function endExclusive(): CarbonImmutable
    {
        return $this->end->addDay();
    }

    /**
     * Whether sales are grouped by day or by month.
     */
    public function unit(): string
    {
        return $this->days() > self::MAX_DAILY_DAYS ? 'month' : 'day';
    }

    /**
     * The equally long period that ends the day before this one starts.
     */
    public function previous(): self
    {
        $end = $this->start->subDay();

        return new self($end->subDays($this->days() - 1), $end);
    }

    /**
     * Map a Y-m-d date to its day (Y-m-d) or month (Y-m) group.
     */
    public function bucketKey(string $date): string
    {
        return $this->unit() === 'month' ? substr($date, 0, 7) : substr($date, 0, 10);
    }

    /**
     * Every day or month in the period, including those without sales.
     *
     * @return array<string, string> bucket key => localized label
     */
    public function buckets(): array
    {
        $monthly = $this->unit() === 'month';
        // Start on the 1st so addMonth() cannot skip a short month.
        $cursor = $monthly ? $this->start->startOfMonth() : $this->start;
        $buckets = [];

        while ($cursor->lessThanOrEqualTo($this->end)) {
            $key = $cursor->format($monthly ? 'Y-m' : 'Y-m-d');
            $buckets[$key] = self::formatDate($cursor, $monthly ? 'month' : 'day');
            $cursor = $monthly ? $cursor->addMonth() : $cursor->addDay();
        }

        return $buckets;
    }

    public function label(): string
    {
        return self::formatDate($this->start).' - '.self::formatDate($this->end);
    }

    /**
     * Format a date in the current language, with the day first for Arabic.
     */
    public static function formatDate(CarbonInterface $date, string $style = 'full'): string
    {
        $locale = app()->getLocale();
        $rtl = config("app.available_locales.{$locale}.dir") === 'rtl';

        $format = match ($style) {
            'month' => $rtl ? 'F Y' : 'M Y',
            'day' => $rtl ? 'j F' : 'M j',
            default => $rtl ? 'j F Y' : 'M j, Y',
        };

        // copy() keeps a mutable Carbon instance from being changed.
        return $date->copy()->locale($locale)->translatedFormat($format);
    }

    /**
     * Query parameters that recreate this period in a link.
     *
     * @return array<string, string>
     */
    public function query(): array
    {
        if ($this->preset !== self::CUSTOM) {
            return ['period' => $this->preset];
        }

        return [
            'period' => self::CUSTOM,
            'from' => $this->start->toDateString(),
            'to' => $this->end->toDateString(),
        ];
    }
}
