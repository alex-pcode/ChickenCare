<?php

namespace Tests\Unit;

use App\Support\MonthToDate;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MonthToDateTest extends TestCase
{
    #[DataProvider('days')]
    public function test_it_compares_the_same_days_of_last_month(string $today, string $from, string $to, string $english, string $serbian): void
    {
        $month = MonthToDate::until(Carbon::parse($today));

        $this->assertSame($from, $month->previousFrom->toDateString());
        $this->assertSame($to, $month->previousTo->toDateString());
        $this->assertSame($english, $month->lastDay());

        app()->setLocale('sr');
        $this->assertSame($serbian, MonthToDate::until(Carbon::parse($today))->lastDay());
    }

    /**
     * @return array<string, array{string, string, string, string, string}>
     */
    public static function days(): array
    {
        return [
            'mid month' => ['2026-12-27 15:00', '2026-11-01', '2026-11-27', '27th', '27.'],
            'first day of the year' => ['2027-01-01', '2026-12-01', '2026-12-01', '1st', '1.'],
            'last month was shorter' => ['2026-03-31', '2026-02-01', '2026-02-28', '28th', '28.'],
            'last month was longer' => ['2026-02-28', '2026-01-01', '2026-01-28', '28th', '28.'],
        ];
    }

    #[DataProvider('trends')]
    public function test_it_only_calls_a_real_change_after_the_first_week(int $day, float $previous, float $current, string $trend): void
    {
        $this->assertSame($trend, MonthToDate::until(Carbon::create(2026, 12, $day))->trend($previous, $current));
    }

    /**
     * @return array<string, array{int, float, float, string}>
     */
    public static function trends(): array
    {
        return [
            'first week, far fewer' => [7, 40, 1, 'early'],
            'first week, nothing before' => [1, 0, 3, 'early'],
            'after it, far fewer' => [8, 40, 1, 'down'],
            'exactly ten percent down' => [20, 40, 36, 'steady'],
            'more than ten percent down' => [20, 40, 35, 'down'],
            'exactly ten percent up' => [20, 40, 44, 'steady'],
            'more than ten percent up' => [20, 40, 45, 'up'],
            'nothing before' => [20, 0, 3, 'new'],
        ];
    }
}
