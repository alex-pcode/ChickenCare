<?php

namespace App\Services;

use App\Models\EggEntry;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class EggDayTotalService
{
    /**
     * Make a day's eggs add up to the given total. Saving the same total twice
     * changes nothing, so a replayed offline save can't count eggs double.
     *
     * Only entries without a size or colour are adjusted, and none are deleted.
     */
    public function set(User $user, Carbon $date, int $total): void
    {
        DB::transaction(function () use ($user, $date, $total): void {
            // Serialise saves per user: there may be no egg entry to lock yet.
            User::query()->whereKey($user->getKey())->lockForUpdate()->first();

            $entries = $user->eggEntries()->whereDate('date', $date->toDateString())->oldest('id')->get();
            $plainEntries = $entries->filter(fn (EggEntry $entry): bool => $entry->size === null && $entry->color === null);
            $difference = $total - (int) $entries->sum('count');

            if ($entries->isEmpty() || ($difference > 0 && $plainEntries->isEmpty())) {
                $user->eggEntries()->create(['date' => $date->toDateString(), 'count' => $difference]);

                return;
            }

            if ($difference > 0) {
                $plainEntries->first()->increment('count', $difference);

                return;
            }

            $surplus = abs($difference);

            foreach ($plainEntries->reverse() as $entry) {
                $removed = min($surplus, $entry->count);

                if ($removed > 0) {
                    $entry->decrement('count', $removed);
                    $surplus -= $removed;
                }
            }
        });
    }

    /**
     * Set a day's total and describe its eggs in one go. The details go to the eggs
     * that have none yet, so a replayed offline save finds nothing left to describe.
     *
     * @param  array{size: ?string, color: ?string, notes: ?string}  $details
     */
    public function setWithDetails(User $user, Carbon $date, int $total, array $details): void
    {
        if ($total === 0) {
            // No eggs, so there is nothing to have a size or colour
            $details = ['size' => null, 'color' => null, 'notes' => $details['notes']];
        }

        DB::transaction(function () use ($user, $date, $total, $details): void {
            $this->set($user, $date, $total);

            if (array_filter($details, filled(...)) === []) {
                return;
            }

            $entries = $user->eggEntries()->whereDate('date', $date->toDateString())->get();

            if ($entries->contains(fn (EggEntry $entry): bool => $entry->only(['size', 'color', 'notes']) === $details)) {
                return;
            }

            $plain = (int) $entries->whereNull('size')->whereNull('color')->sum('count');

            if ($plain > 0 || $total === 0) {
                $this->addGroup($user, $date, ['count' => $plain, ...$details], alreadyCounted: true);
            }
        });
    }

    /**
     * Record eggs with a size, colour or note. When they were already part of the
     * day's total they are moved out of the eggs without a size or colour, so the
     * total stays the same.
     *
     * @param  array{count: int, size: ?string, color: ?string, notes: ?string}  $group
     */
    public function addGroup(User $user, Carbon $date, array $group, bool $alreadyCounted): void
    {
        DB::transaction(function () use ($user, $date, $group, $alreadyCounted): void {
            User::query()->whereKey($user->getKey())->lockForUpdate()->first();

            if ($alreadyCounted) {
                $this->takeFromPlainEntries($user, $date, $group['count']);
            }

            $user->eggEntries()->create(['date' => $date->toDateString(), ...$group]);
        });
    }

    /**
     * Give every past day of a month that has no entry the same number of eggs.
     */
    public function fillEmptyDays(User $user, Carbon $month, int $count): int
    {
        return DB::transaction(function () use ($user, $month, $count): int {
            User::query()->whereKey($user->getKey())->lockForUpdate()->first();

            $first = $month->copy()->startOfMonth();
            $last = $month->copy()->endOfMonth()->startOfDay()->min(Carbon::yesterday());

            $logged = $user->eggEntries()
                ->whereDate('date', '>=', $first->toDateString())
                ->whereDate('date', '<=', $last->toDateString())
                ->pluck('date')
                ->map(fn (Carbon $date): string => $date->toDateString())
                ->flip();
            $filled = 0;

            for ($date = $first->copy(); $date->lte($last); $date->addDay()) {
                if (! $logged->has($date->toDateString())) {
                    $user->eggEntries()->create(['date' => $date->toDateString(), 'count' => $count]);
                    $filled++;
                }
            }

            return $filled;
        });
    }

    /**
     * Entries left empty are removed, unless they carry a note.
     */
    private function takeFromPlainEntries(User $user, Carbon $date, int $count): void
    {
        $entries = $user->eggEntries()
            ->whereDate('date', $date->toDateString())
            ->whereNull('size')
            ->whereNull('color')
            ->oldest('id')
            ->get();

        foreach ($entries as $entry) {
            $taken = min($count, $entry->count);
            $count -= $taken;
            $entry->count -= $taken;

            if ($entry->count === 0 && blank($entry->notes)) {
                $entry->delete();
            } else {
                $entry->save();
            }
        }
    }

    /**
     * Eggs on this day that were logged with a size or colour.
     */
    public function detailedCount(User $user, Carbon $date): int
    {
        return (int) $user->eggEntries()
            ->whereDate('date', $date->toDateString())
            ->where(fn ($query) => $query->whereNotNull('size')->orWhereNotNull('color'))
            ->sum('count');
    }
}
