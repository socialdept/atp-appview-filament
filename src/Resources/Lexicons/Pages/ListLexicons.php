<?php

namespace SocialDept\AtpAppviewFilament\Resources\Lexicons\Pages;

use Filament\Resources\Pages\ListRecords;
use SocialDept\AtpAppviewFilament\Resources\Concerns\HasPageWidgets;
use SocialDept\AtpAppviewFilament\Resources\Lexicons\LexiconResource;

class ListLexicons extends ListRecords
{
    use HasPageWidgets;

    protected static string $resource = LexiconResource::class;
}
