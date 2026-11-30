<?php

namespace SocialDept\AtpAppviewFilament\Resources\Access;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use SocialDept\AtpAppview\Invites\Invites;
use SocialDept\AtpAppview\Invites\Models\Access;
use SocialDept\AtpAppview\Invites\Models\Invite;
use SocialDept\AtpAppviewFilament\Resources\Concerns\InPluginNavigationGroup;
use SocialDept\AtpAppviewFilament\Support\Hosted;
use SocialDept\AtpAppviewFilament\Tables\AccountColumn;

/**
 * Every account that reached the invite gate: those waiting, those let in
 * and how, and those turned away again.
 */
class AccessResource extends Resource
{
    use InPluginNavigationGroup;

    protected static string $navigationTopic = 'accounts';

    protected static int $topicSort = 2;

    protected static ?string $model = Access::class;

    protected static ?string $slug = 'appview/waitlist';

    protected static ?string $navigationLabel = 'Waitlist';

    protected static ?string $modelLabel = 'account';

    protected static ?string $pluralModelLabel = 'accounts';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-queue-list';

    protected static ?int $navigationSort = 7;

    public const VIA = [
        Access::VIA_INVITE => 'Invite code',
        Access::VIA_OPERATOR => 'Let in by an admin',
        Access::VIA_EXISTING => 'User before the gate',
        Access::VIA_HOSTED => 'Hosted here',
        Access::VIA_WAITLIST => 'From the waitlist',
    ];

    public static function getNavigationBadge(): ?string
    {
        $waiting = app(Invites::class)->waiting()->count();

        return $waiting > 0 ? number_format($waiting) : null;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $access = $query->getModel();

                // Whose code each account came in on, read with the page.
                return $query->select($access->qualifyColumn('*'))->addSelect([
                    'inviter_did' => Invite::query()->select('owner_did')->whereColumn('id', $access->qualifyColumn('invite_id')),
                ]);
            })
            ->columns([
                AccountColumn::make('did')->searchable()->weight('medium'),
                TextColumn::make('state')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => ucfirst($state))
                    ->color(fn (string $state) => match ($state) {
                        Access::ADMITTED => 'success',
                        Access::REVOKED => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('via')->label('Came in')->formatStateUsing(fn (?string $state) => self::VIA[$state] ?? $state)->placeholder('Not yet')->color('gray'),
                AccountColumn::make('inviter_did')->label('Invited by')->placeholder('No one'),
                TextColumn::make('attempts')->label('Sign-in attempts')->numeric()->sortable()->color('gray'),
                TextColumn::make('created_at')->label('First seen')->since()->sortable()->color('gray'),
                TextColumn::make('last_attempt_at')->label('Last attempt')->since()->sortable()->placeholder('None')->color('gray'),
                TextColumn::make('admitted_at')->label('Let in')->since()->sortable()->placeholder('Not yet')->color('gray'),
            ])
            ->defaultSort('created_at')
            ->filters([
                SelectFilter::make('via')->label('Came in')->options(self::VIA),
            ])
            ->recordActions([
                Action::make('admit')
                    ->label('Let in')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (Access $record) => $record->state !== Access::ADMITTED)
                    ->action(fn (Access $record) => app(Invites::class)->admit($record->did, auth()->user())),
                ActionGroup::make([
                    Action::make('deny')
                        ->label('Stop invites')
                        ->icon('heroicon-o-no-symbol')
                        ->requiresConfirmation()
                        ->modalDescription('The account earns no more codes, and the codes it holds are disabled.')
                        ->visible(fn (Access $record) => $record->isAdmitted() && $record->invites_allowed)
                        ->action(fn (Access $record) => app(Invites::class)->deny($record->did)),
                    Action::make('allow')
                        ->label('Allow invites')
                        ->icon('heroicon-o-ticket')
                        ->visible(fn (Access $record) => $record->isAdmitted() && ! $record->invites_allowed)
                        ->action(fn (Access $record) => app(Invites::class)->allow($record->did)),
                    Action::make('revoke')
                        ->label('Revoke access')
                        ->icon('heroicon-o-x-mark')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalDescription('The account can no longer sign in here, and cannot redeem another code.')
                        ->visible(fn (Access $record) => $record->isAdmitted())
                        ->action(fn (Access $record) => app(Invites::class)->revoke($record->did, auth()->user())),
                    Action::make('revokeAndTakeDown')
                        ->label('Revoke and take down')
                        ->icon('heroicon-o-shield-exclamation')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalDescription('The account can no longer sign in here, and is taken down on the hosting PDS.')
                        ->visible(fn (Access $record) => $record->isAdmitted() && Hosted::onHostingPds($record->did))
                        ->action(fn (Access $record) => app(Invites::class)->revoke($record->did, auth()->user(), takedown: true, reason: 'Access revoked')),
                ]),
            ])
            ->emptyStateHeading('No accounts here')
            ->emptyStateDescription('Accounts appear here when they reach the invite gate.');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListAccess::route('/')];
    }
}
