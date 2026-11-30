<?php

namespace SocialDept\AtpAppviewFilament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use SocialDept\AtpAppview\Invites\Invites;
use SocialDept\AtpAppviewFilament\Resources\Access\AccessResource;
use SocialDept\AtpAppviewFilament\Resources\Invites\InviteResource;
use SocialDept\AtpAppviewFilament\Support\InvitesStatus;
use SocialDept\AtpAppviewFilament\Widgets\Concerns\HasStatColumns;

class InvitesOverview extends StatsOverviewWidget
{
    use HasStatColumns;

    protected static ?int $sort = 5;

    protected ?string $pollingInterval = '30s';

    protected ?string $heading = 'Invites';

    /** How accounts came in, short enough for a card's one line. */
    private const CAME_IN = [
        'invite' => 'by code',
        'operator' => 'by an admin',
        'existing' => 'existing',
        'hosted' => 'hosted',
        'waitlist' => 'from the waitlist',
    ];

    protected function getStats(): array
    {
        $status = app(InvitesStatus::class);
        $days = InvitesStatus::WINDOW_DAYS;
        $waiting = $status->waiting();
        $admitted = $status->admitted();
        $used = $status->used();
        $available = $status->available();
        $away = $status->turnedAway();
        $every = config('atp-appview.auth.invites.earn_every');

        return [
            Stat::make('Waiting', number_format($waiting['waiting']))
                ->description($waiting['waiting'] === 0 ? 'No one waiting' : ($waiting['recent'] > 0 ? sprintf('+%s in %dd', number_format($waiting['recent']), $days) : "None new in {$days}d"))
                ->descriptionIcon('heroicon-m-queue-list')
                ->chart(self::line($waiting['line']))
                ->url(AccessResource::getUrl('index'))
                ->color($waiting['waiting'] > 0 ? 'warning' : 'gray'),
            Stat::make("Let in, {$days} days", number_format($admitted['total']))
                ->description($admitted['total'] === 0 ? 'No one new' : self::breakdown($admitted['via'], self::CAME_IN))
                ->descriptionIcon('heroicon-m-arrow-right-end-on-rectangle')
                ->chart(self::line($admitted['line']))
                ->color('gray'),
            Stat::make("Codes used, {$days} days", number_format($used['total']))
                ->description($used['total'] === 0 ? 'None used' : sprintf('%s new, %s existing', number_format($used['signUps']), number_format($used['signIns'])))
                ->descriptionIcon('heroicon-m-ticket')
                ->chart(self::line($used['line']))
                ->color('gray'),
            Stat::make('Available codes', number_format($available['total']))
                ->description($available['total'] === 0 ? 'None available' : self::breakdown($available['sources'], InviteResource::SOURCES))
                ->descriptionIcon('heroicon-m-gift')
                ->chart(self::line($available['line']))
                ->url(InviteResource::getUrl('index'))
                ->color('gray'),
            Stat::make('Gate', app(Invites::class)->gated() ? 'On' : 'Off')
                ->description($every ? "A code every {$every}" : 'No codes earned')
                ->descriptionIcon(app(Invites::class)->gated() ? 'heroicon-m-lock-closed' : 'heroicon-m-lock-open')
                ->color(app(Invites::class)->gated() ? 'success' : 'gray'),
            Stat::make('Revoked', number_format($away['revoked']))
                ->description($away['stopped'] === 0 ? 'No invites stopped' : trans_choice('{1} 1 account with invites stopped|[2,*] :count accounts with invites stopped', $away['stopped']))
                ->descriptionIcon('heroicon-m-no-symbol')
                ->color($away['revoked'] > 0 ? 'danger' : 'gray'),
        ];
    }

    /**
     * A card's line, left out when nothing happened in the whole range.
     *
     * @param  list<int>  $values
     * @return list<int>|null
     */
    private static function line(array $values): ?array
    {
        return array_sum($values) === 0 ? null : $values;
    }

    /**
     * The two largest groups, as "3 invite code, 1 from the waitlist".
     *
     * @param  array<string, int>  $counts
     * @param  array<string, string>  $labels
     */
    private static function breakdown(array $counts, array $labels): string
    {
        return collect($counts)->take(2)
            ->map(fn (int $total, string $key) => number_format($total).' '.lcfirst($labels[$key] ?? $key))
            ->implode(', ');
    }
}
