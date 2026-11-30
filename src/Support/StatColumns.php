<?php

namespace SocialDept\AtpAppviewFilament\Support;

/**
 * How a row of stat cards lays out, by how many cards it has, so a card
 * keeps room for a one-line description. Filament's own default puts four
 * cards side by side from a 576px wide container, which leaves each about
 * 160px on a tablet. The keys are container breakpoints, with the screen
 * breakpoints ("!@") for browsers without container queries.
 *
 * - Up to three, or a multiple of three: side by side from 512px.
 * - Otherwise: two across from 512px, all four from 768px.
 */
final class StatColumns
{
    /**
     * @return array<string, int>
     */
    public static function for(int $count): array
    {
        return match (true) {
            $count <= 3 => ['@lg' => max(1, $count), '!@md' => max(1, $count)],
            $count % 3 === 0 => ['@lg' => 3, '!@md' => 3],
            default => ['@lg' => 2, '@3xl' => 4, '!@md' => 2, '!@lg' => 4],
        };
    }
}
