<?php

namespace SocialDept\AtpAppviewFilament\Resources\Access\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use SocialDept\AtpAppview\Invites\Invites;
use SocialDept\AtpAppview\Invites\Models\Access;
use SocialDept\AtpAppviewFilament\Resources\Access\AccessResource;

class ListAccess extends ListRecords
{
    protected static string $resource = AccessResource::class;

    protected ?string $heading = 'Waitlist';

    public function getTabs(): array
    {
        $count = fn (string $state) => Access::query()->where('state', $state)->count();

        return [
            'waiting' => Tab::make('Waiting')->badge($count(Access::WAITING))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('state', Access::WAITING)),
            'admitted' => Tab::make('Let in')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('state', Access::ADMITTED)),
            'revoked' => Tab::make('Revoked')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('state', Access::REVOKED)),
        ];
    }

    /**
     * The tabs line up with the title, where Filament centers them.
     */
    public function getTabsContentComponent(): Component
    {
        return parent::getTabsContentComponent()->extraAttributes(['class' => 'atp-tabs-start']);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('admitNext')
                ->label('Let in the next')
                ->icon('heroicon-o-arrow-right-end-on-rectangle')
                ->modalDescription('Lets in the accounts that have waited longest.')
                ->schema([
                    TextInput::make('count')->label('Accounts')->integer()->minValue(1)->maxValue(1000)->default(50)->required(),
                ])
                ->visible(fn () => app(Invites::class)->waiting()->exists())
                ->action(function (array $data) {
                    $admitted = app(Invites::class)->admitWaiting((int) $data['count'], auth()->user());
                    Notification::make()->success()->title(trans_choice('{1} 1 account let in.|[2,*] :count accounts let in.', $admitted->count()))->send();
                }),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return [];
    }
}
