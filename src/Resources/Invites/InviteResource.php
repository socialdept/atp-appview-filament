<?php

namespace SocialDept\AtpAppviewFilament\Resources\Invites;

use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use SocialDept\AtpAppview\Invites\Invites;
use SocialDept\AtpAppview\Invites\Models\Invite;
use SocialDept\AtpAppviewFilament\Resources\Concerns\InPluginNavigationGroup;
use SocialDept\AtpAppviewFilament\Tables\AccountColumn;

/**
 * Every invite code: who holds it, how it came about, and how much of it is left.
 */
class InviteResource extends Resource
{
    use InPluginNavigationGroup;

    protected static string $navigationTopic = 'accounts';

    protected static int $topicSort = 3;

    protected static ?string $model = Invite::class;

    protected static ?string $slug = 'appview/invites';

    protected static ?string $navigationLabel = 'Invite codes';

    protected static ?string $modelLabel = 'invite code';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-ticket';

    protected static ?int $navigationSort = 8;

    public const SOURCES = [
        Invite::EARNED => 'Earned',
        Invite::GIFT => 'Given',
        Invite::ISSUED => 'Issued',
        Invite::SIGNUP => 'Sign-up',
    ];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->fontFamily('mono')->copyable()->searchable()->weight('medium'),
                AccountColumn::make('owner_did')->label('Held by')->placeholder(fn () => (string) config('app.name'))->searchable(),
                TextColumn::make('source')->badge()->color('gray')->formatStateUsing(fn (string $state) => self::SOURCES[$state] ?? $state),
                TextColumn::make('uses')->label('Used')->state(fn (Invite $record) => "{$record->uses} of {$record->max_uses}"),
                TextColumn::make('state')
                    ->state(fn (Invite $record) => self::state($record))
                    ->badge()
                    ->color(fn (string $state) => $state === 'Available' ? 'success' : 'gray'),
                TextColumn::make('created_at')->label('Made')->since()->sortable()->color('gray'),
                TextColumn::make('expires_at')->label('Expires')->since()->placeholder('Never')->color('gray'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('source')->options(self::SOURCES),
                SelectFilter::make('state')
                    ->options(['available' => 'Available', 'used' => 'Used up', 'expired' => 'Expired', 'disabled' => 'Disabled'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'available' => $query->available(),
                        'used' => $query->whereColumn('uses', '>=', 'max_uses'),
                        'expired' => $query->whereNull('disabled_at')->where('expires_at', '<=', now()),
                        'disabled' => $query->whereNotNull('disabled_at'),
                        default => $query,
                    }),
            ])
            ->recordActions([
                Action::make('disable')
                    ->label('Disable')
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('The code can no longer be used to sign in, or to sign up on the hosting PDS. Accounts it already let in keep their access.')
                    ->visible(fn (Invite $record) => $record->isAvailable())
                    ->action(fn (Invite $record) => app(Invites::class)->disable($record)),
            ])
            ->emptyStateHeading('No invite codes yet')
            ->emptyStateDescription('Codes appear here when they are issued, given to an account, earned, or made for a sign-up.');
    }

    public static function state(Invite $invite): string
    {
        return match (true) {
            $invite->disabled_at !== null => 'Disabled',
            $invite->isUsedUp() => 'Used up',
            $invite->isExpired() => 'Expired',
            default => 'Available',
        };
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListInvites::route('/')];
    }
}
