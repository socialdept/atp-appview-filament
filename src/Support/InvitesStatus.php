<?php

namespace SocialDept\AtpAppviewFilament\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use SocialDept\AtpAppview\Invites\Models\Access;
use SocialDept\AtpAppview\Invites\Models\Invite;
use SocialDept\AtpAppview\Invites\Models\InviteUse;

/**
 * The figures behind the invite widgets, read from the invite tables. Each
 * row carries its own date, so the daily lines are counted from the rows and
 * need no rollup. Nothing here writes, so reading earns no codes.
 */
final class InvitesStatus
{
    /** How far back "recent" reaches. */
    public const WINDOW_DAYS = 7;

    /** How many days each card's line covers. */
    public const TREND_DAYS = 14;

    /**
     * @return array{waiting: int, recent: int, line: list<int>}
     */
    public function waiting(): array
    {
        $waiting = Access::query()->where('state', Access::WAITING);

        return [
            'waiting' => (clone $waiting)->count(),
            'recent' => (clone $waiting)->where('created_at', '>=', $this->since())->count(),
            'line' => $this->perDay(Access::query(), 'created_at'),
        ];
    }

    /**
     * Accounts let in recently, by how they came in, most first.
     *
     * @return array{total: int, via: array<string, int>, line: list<int>}
     */
    public function admitted(): array
    {
        $via = Access::query()->where('state', Access::ADMITTED)->where('admitted_at', '>=', $this->since())
            ->selectRaw('via, count(*) as total')->groupBy('via')->orderByDesc('total')
            ->pluck('total', 'via')->map(fn ($total) => (int) $total)->all();

        return [
            'total' => array_sum($via),
            'via' => $via,
            'line' => $this->perDay(Access::query()->whereNotNull('admitted_at'), 'admitted_at'),
        ];
    }

    /**
     * Codes used recently, at sign-up on the PDS and at sign-in.
     *
     * @return array{total: int, signUps: int, signIns: int, line: list<int>}
     */
    public function used(): array
    {
        $paths = InviteUse::query()->where('used_at', '>=', $this->since())
            ->selectRaw('path, count(*) as total')->groupBy('path')
            ->pluck('total', 'path')->map(fn ($total) => (int) $total)->all();

        return [
            'total' => array_sum($paths),
            'signUps' => $paths[InviteUse::SIGN_UP] ?? 0,
            'signIns' => $paths[InviteUse::SIGN_IN] ?? 0,
            'line' => $this->perDay(InviteUse::query(), 'used_at'),
        ];
    }

    /**
     * Codes that can still be used, by where they came from, most first.
     *
     * @return array{total: int, sources: array<string, int>, line: list<int>}
     */
    public function available(): array
    {
        $sources = Invite::query()->available()
            ->selectRaw('source, count(*) as total')->groupBy('source')->orderByDesc('total')
            ->pluck('total', 'source')->map(fn ($total) => (int) $total)->all();

        return [
            'total' => array_sum($sources),
            'sources' => $sources,
            'line' => $this->perDay(Invite::query(), 'created_at'),
        ];
    }

    /**
     * @return array{revoked: int, stopped: int}
     */
    public function turnedAway(): array
    {
        return [
            'revoked' => Access::query()->where('state', Access::REVOKED)->count(),
            'stopped' => Access::query()->where('state', Access::ADMITTED)->where('invites_allowed', false)->count(),
        ];
    }

    /**
     * How many rows fall on each of the last TREND_DAYS days, oldest first,
     * today included.
     *
     * @return list<int>
     */
    public function perDay(Builder $query, string $column): array
    {
        $start = CarbonImmutable::now()->startOfDay()->subDays(self::TREND_DAYS - 1);
        $counts = $query->where($column, '>=', $start)
            ->selectRaw("date({$column}) as day, count(*) as total")
            ->groupByRaw("date({$column})")
            ->pluck('total', 'day')
            ->all();

        return collect(range(0, self::TREND_DAYS - 1))
            ->map(fn (int $offset) => (int) ($counts[$start->addDays($offset)->toDateString()] ?? 0))
            ->all();
    }

    private function since(): CarbonImmutable
    {
        return CarbonImmutable::now()->subDays(self::WINDOW_DAYS);
    }
}
