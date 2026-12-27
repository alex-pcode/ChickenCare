<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * A whole year ("2025") or one month ("2025-03") to show records from.
 */
final class RecordPeriod
{
    private function __construct(
        public readonly string $key,
        public readonly Carbon $from,
        public readonly Carbon $until,
    ) {}

    /**
     * Null for anything that isn't a year or a month, which means all records.
     */
    public static function tryFrom(mixed $value): ?self
    {
        if (! is_string($value) || ! preg_match('/^(20\d{2})(?:-(0[1-9]|1[0-2]))?$/D', $value, $parts)) {
            return null;
        }

        $from = Carbon::create((int) $parts[1], (int) ($parts[2] ?? 1));

        return new self($value, $from, isset($parts[2]) ? $from->copy()->addMonth() : $from->copy()->addYear());
    }

    /**
     * @template TQuery of Builder|Relation
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    public function constrain(Builder|Relation $query, string $column): Builder|Relation
    {
        return $query
            ->where($column, '>=', $this->from->toDateString())
            ->where($column, '<', $this->until->toDateString());
    }

    /**
     * The months that have records, newest first. The chosen one stays on the list when its last record is deleted.
     *
     * @return list<Carbon>
     */
    public static function months(Builder|Relation $query, string $column, ?self $chosen = null): array
    {
        return $query->toBase()
            ->selectRaw('DISTINCT substr('.$query->getModel()->qualifyColumn($column).', 1, 7) as month')
            ->pluck('month')
            ->when($chosen, fn ($months) => $months->contains(fn (string $month): bool => str_starts_with($month, $chosen->key))
                ? $months
                : $months->push($chosen->from->format('Y-m')))
            ->sortDesc()
            ->map(fn (string $month): Carbon => Carbon::createFromFormat('!Y-m', $month))
            ->values()
            ->all();
    }
}
