<?php

namespace SocialDept\AtpAppviewFilament\Widgets;

use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use SocialDept\AtpAppview\Invites\Invites;
use SocialDept\AtpAppview\Invites\Models\Access;
use SocialDept\AtpAppviewFilament\Resources\Access\AccessResource;
use SocialDept\AtpAppviewFilament\Tables\AccountColumn;

/**
 * The accounts at the front of the waitlist, the ones "Let in the next" takes first.
 */
class WaitingLongest extends TableWidget
{
    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Waiting longest';

    public static function canView(): bool
    {
        return app(Invites::class)->gated();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => app(Invites::class)->waiting()->oldest())
            ->columns([
                AccountColumn::make('did')->weight('medium'),
                TextColumn::make('attempts')->label('Sign-in attempts')->numeric()->color('gray'),
                TextColumn::make('created_at')->label('Waiting since')->since()->color('gray'),
                TextColumn::make('last_attempt_at')->label('Last attempt')->since()->placeholder('None')->color('gray'),
            ])
            ->recordActions([
                Action::make('admit')
                    ->label('Let in')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->action(fn (Access $record) => app(Invites::class)->admit($record->did, auth()->user())),
            ])
            ->headerActions([
                Action::make('all')->label('Open the waitlist')->link()->url(AccessResource::getUrl('index')),
            ])
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('No one waiting')
            ->emptyStateDescription('Accounts turned away at the invite gate wait here.');
    }
}
