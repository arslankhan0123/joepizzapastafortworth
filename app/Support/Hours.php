<?php

namespace App\Support;

use App\Models\Category;
use Carbon\CarbonInterface;

class Hours
{
    public static function now(): CarbonInterface
    {
        return now(config('restaurant.timezone'));
    }

    /** @return array{open: string, close: string}|null */
    public static function forDay(CarbonInterface $at): ?array
    {
        return config('restaurant.hours.' . $at->dayOfWeekIso);
    }

    private static function at(CarbonInterface $day, string $hhmm): CarbonInterface
    {
        [$h, $m] = array_map('intval', explode(':', $hhmm));

        return $day->copy()->setTime($h, $m, 0);
    }

    public static function isOpen(?CarbonInterface $at = null): bool
    {
        $at ??= self::now();
        $day = self::forDay($at);

        if (! $day) {
            return false;
        }

        return $at->greaterThanOrEqualTo(self::at($at, $day['open']))
            && $at->lessThan(self::at($at, $day['close']));
    }

    public static function isLunchTime(?CarbonInterface $at = null): bool
    {
        $at ??= self::now();
        $lunch = config('restaurant.lunch');

        return $at->greaterThanOrEqualTo(self::at($at, $lunch['start']))
            && $at->lessThan(self::at($at, $lunch['end']));
    }

    public static function categoryAvailable(Category $category, ?CarbonInterface $at = null): bool
    {
        $at ??= self::now();

        if ($category->lunch_only && ! self::isLunchTime($at)) {
            return false;
        }

        if ($category->weekdays_only && $at->dayOfWeekIso > 5) {
            return false;
        }

        return true;
    }

    public static function unavailableReason(Category $category): string
    {
        $parts = [];
        if ($category->weekdays_only) {
            $parts[] = 'Monday to Friday';
        }
        if ($category->lunch_only) {
            $lunch = config('restaurant.lunch');
            $parts[] = self::label($lunch['start']) . ' - ' . self::label($lunch['end']) . ' CT';
        }

        return $parts ? 'Available ' . implode(', ', $parts) . ' only' : 'Not available right now';
    }

    public static function label(string $hhmm): string
    {
        return \Carbon\Carbon::createFromFormat('H:i', $hhmm)->format('g:i A');
    }

    public static function todayLabel(?CarbonInterface $at = null): string
    {
        $day = self::forDay($at ?? self::now());

        return $day ? self::label($day['open']) . ' - ' . self::label($day['close']) : 'Closed today';
    }

    /** @return array<int, array{day: string, hours: string, today: bool}> */
    public static function week(): array
    {
        $today = self::now()->dayOfWeekIso;
        $names = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
        $rows = [];

        foreach ($names as $iso => $name) {
            $d = config("restaurant.hours.$iso");
            $rows[] = [
                'day' => $name,
                'hours' => $d ? self::label($d['open']) . ' - ' . self::label($d['close']) : 'Closed',
                'today' => $iso === $today,
            ];
        }

        return $rows;
    }
}
