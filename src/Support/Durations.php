<?php

namespace SocialDept\AtpAppviewFilament\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Short times for cards and notices, where space is tight.
 */
final class Durations
{
    /**
     * How long ago, such as "4m ago", or $never.
     */
    public static function ago(Carbon|string|null $at, string $never = 'never'): string
    {
        return $at === null ? $never : Carbon::parse($at)->diffForHumans(short: true);
    }

    /**
     * A rough duration in words, such as "~14 minutes" or "~2 hours 10 minutes".
     */
    public static function minutes(?int $minutes): ?string
    {
        $unit = fn (int $count, string $word) => $count.' '.Str::plural($word, $count);

        return match (true) {
            $minutes === null => null,
            $minutes < 60 => '~'.$unit(max(1, $minutes), 'minute'),
            $minutes % 60 === 0 || $minutes >= 600 => '~'.$unit(intdiv($minutes, 60), 'hour'),
            default => '~'.$unit(intdiv($minutes, 60), 'hour').' '.$unit($minutes % 60, 'minute'),
        };
    }
}
