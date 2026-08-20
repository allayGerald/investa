<?php

namespace App\Services\Dse;

use Carbon\Carbon;

/**
 * Trading-day and market-hours helper for the Dar es Salaam Stock Exchange.
 *
 * Centralises weekend/public-holiday logic so both the live intraday updater
 * and the historical daily-report importer share a single source of truth.
 */
class DseCalendar
{
    public function isTradingDay(Carbon $date): bool
    {
        if ($date->isWeekend()) {
            return false;
        }

        return ! $this->isPublicHoliday($date);
    }

    public function isPublicHoliday(Carbon $date): bool
    {
        return in_array($date->format('Y-m-d'), $this->holidays($date->year), true);
    }

    public function isMarketHours(?Carbon $now = null): bool
    {
        $now ??= Carbon::now();
        $open = Carbon::createFromTimeString(config('services.dse.market_open_time'));
        $close = Carbon::createFromTimeString(config('services.dse.market_close_time'));

        return $now->between($open, $close);
    }

    /**
     * Tanzanian public holidays (fixed + Easter-derived) for a given year.
     *
     * @return array<int, string> ISO Y-m-d dates
     */
    public function holidays(int $year): array
    {
        $holidays = [
            "{$year}-01-01", // New Year's Day
            "{$year}-01-12", // Zanzibar Revolution Day
            "{$year}-04-26", // Union Day
            "{$year}-05-01", // Labour Day
            "{$year}-07-07", // Saba Saba Day
            "{$year}-08-08", // Nane Nane Day
            "{$year}-12-09", // Independence Day
            "{$year}-12-25", // Christmas Day
            "{$year}-12-26", // Boxing Day
        ];

        $easter = Carbon::createFromTimestamp(easter_date($year));
        $holidays[] = $easter->copy()->subDays(2)->format('Y-m-d'); // Good Friday
        $holidays[] = $easter->copy()->addDay()->format('Y-m-d');    // Easter Monday

        return $holidays;
    }
}
