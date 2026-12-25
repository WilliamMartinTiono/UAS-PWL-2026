<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class DateRange
{
    public function __construct(public ?CarbonImmutable $from, public ?CarbonImmutable $to) {}

    /**
     * Read the "from" and "to" calendar inputs.
     */
    public static function fromRequest(Request $request, ?CarbonImmutable $defaultFrom = null, ?CarbonImmutable $defaultTo = null): self
    {
        $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d']]);

        $from = $request->filled('from') ? CarbonImmutable::parse($request->input('from')) : $defaultFrom;
        $to = $request->filled('to') ? CarbonImmutable::parse($request->input('to')) : $defaultTo;

        if ($from && $to && $from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return new self($from?->startOfDay(), $to?->endOfDay());
    }

    /**
     * Build the range for a named period around a date.
     */
    public static function forPeriod(string $period, CarbonImmutable $date): self
    {
        return match ($period) {
            'daily' => new self($date->startOfDay(), $date->endOfDay()),
            'weekly' => new self($date->startOfWeek(), $date->endOfWeek()),
            'monthly' => new self($date->startOfMonth(), $date->endOfMonth()),
            'yearly' => new self($date->startOfYear(), $date->endOfYear()),
            default => new self(null, null),
        };
    }

    /**
     * @template TBuilder of \Illuminate\Contracts\Database\Query\Builder
     *
     * @param  TBuilder  $query
     * @return TBuilder
     */
    public function apply($query, string $column = 'created_at')
    {
        return $query
            ->when($this->from, fn ($q) => $q->where($column, '>=', $this->from))
            ->when($this->to, fn ($q) => $q->where($column, '<=', $this->to));
    }
}
