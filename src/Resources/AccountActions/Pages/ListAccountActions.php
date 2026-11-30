<?php

namespace SocialDept\AtpAppviewFilament\Resources\AccountActions\Pages;

use Filament\Resources\Pages\ListRecords;
use SocialDept\AtpAppviewFilament\Resources\AccountActions\AccountActionResource;
use SocialDept\AtpAppviewFilament\Resources\Concerns\HasPageWidgets;

class ListAccountActions extends ListRecords
{
    use HasPageWidgets;

    protected static string $resource = AccountActionResource::class;

    protected ?string $heading = 'Moderation log';

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return [];
    }
}
