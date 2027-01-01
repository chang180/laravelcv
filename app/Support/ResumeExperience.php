<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class ResumeExperience
{
    /**
     * Sort experience entries with the most recent first.
     *
     * @param  array<int, array<string, mixed>>  $experience
     * @return array<int, array<string, mixed>>
     */
    public static function sort(array $experience): array
    {
        usort($experience, fn (array $a, array $b): int => strcmp(
            self::sortKey($b),
            self::sortKey($a),
        ));

        return array_values($experience);
    }

    /**
     * Format an entry's dates, for example "2021.07 – 至今".
     *
     * @param  array<string, mixed>  $entry
     */
    public static function period(array $entry): string
    {
        $month = fn (?string $date): string => filled($date) ? str_replace('-', '.', substr($date, 0, 7)) : '';
        $end = ($entry['current'] ?? false) ? '至今' : $month($entry['end_date'] ?? null);

        return implode(' – ', array_filter([$month($entry['start_date'] ?? null), $end]));
    }

    /**
     * How long an entry lasted, counting the first and last month.
     *
     * @param  array<string, mixed>  $entry
     */
    public static function duration(array $entry): string
    {
        $current = (bool) ($entry['current'] ?? false);

        if (blank($entry['start_date'] ?? null) || (! $current && blank($entry['end_date'] ?? null))) {
            return '';
        }

        $end = $current ? now() : Carbon::parse($entry['end_date']);
        $months = (int) Carbon::parse($entry['start_date'])->startOfMonth()->diffInMonths($end->copy()->startOfMonth()) + 1;
        $years = intdiv($months, 12);

        return trim(($years ? "{$years} 年 " : '').($months % 12 ? ($months % 12).' 個月' : ''));
    }

    /**
     * @param  array<string, mixed>  $experience
     */
    private static function sortKey(array $experience): string
    {
        if ($experience['current'] ?? false) {
            return '9999-12-31';
        }

        return ($experience['end_date'] ?? '') ?: (($experience['start_date'] ?? '') ?: '0000-01-01');
    }
}
