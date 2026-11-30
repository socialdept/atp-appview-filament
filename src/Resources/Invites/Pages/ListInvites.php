<?php

namespace SocialDept\AtpAppviewFilament\Resources\Invites\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use SocialDept\AtpAppview\Invites\Invites;
use SocialDept\AtpAppviewFilament\Forms\AccountSelect;
use SocialDept\AtpAppviewFilament\Resources\Invites\InviteResource;
use SocialDept\AtpSupport\Facades\Resolver;
use SocialDept\AtpSupport\Identity;
use Throwable;

class ListInvites extends ListRecords
{
    protected static string $resource = InviteResource::class;

    protected ?string $heading = 'Invite codes';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('give')
                ->label('Give codes')
                ->icon('heroicon-o-gift')
                ->modalDescription('Codes for an account to pass on. Given codes do not count toward what it earns.')
                ->schema([
                    AccountSelect::make('account')->required(),
                    TextInput::make('count')->label('Codes')->integer()->minValue(1)->maxValue(50)->default(1)->required(),
                    TextInput::make('uses')->label('Uses per code')->integer()->minValue(1)->maxValue(100)->default(1)->required(),
                ])
                ->action(function (array $data, Action $action) {
                    $did = $this->did((string) $data['account']);

                    if ($did === null) {
                        Notification::make()->danger()->title('The account could not be found.')->send();
                        $action->halt();
                    }

                    $given = app(Invites::class)->give($did, (int) $data['count'], (int) $data['uses'], auth()->user());
                    Notification::make()->success()->title(trans_choice('{1} 1 code given.|[2,*] :count codes given.', $given->count()))->send();
                }),
            Action::make('issue')
                ->label('Issue a code')
                ->icon('heroicon-o-plus')
                ->modalDescription('A code held by no account.')
                ->schema([
                    TextInput::make('uses')->label('Uses')->integer()->minValue(1)->maxValue(1000)->default(1)->required(),
                    TextInput::make('days')->label('Expires after')->suffix('days')->integer()->minValue(1)->helperText('Leave empty for a code that does not expire.'),
                ])
                ->action(function (array $data) {
                    $invite = app(Invites::class)->issue(auth()->user(), (int) $data['uses'], filled($data['days'] ?? null) ? (int) $data['days'] * 1440 : null);
                    Notification::make()->success()->title('Code issued.')->body($invite->code)->persistent()->send();
                }),
        ];
    }

    private function did(string $account): ?string
    {
        $account = ltrim(trim($account), '@');

        if (Identity::isDid($account)) {
            return $account;
        }

        try {
            return Identity::isHandle($account) ? Resolver::handleToDid($account) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return [];
    }
}
