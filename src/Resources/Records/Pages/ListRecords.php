<?php

namespace SocialDept\AtpAppviewFilament\Resources\Records\Pages;

use Filament\Resources\Pages\ListRecords as BaseListRecords;
use SocialDept\AtpAppviewFilament\Resources\Concerns\HasPageWidgets;
use SocialDept\AtpAppviewFilament\Resources\Records\RecordResource;

class ListRecords extends BaseListRecords
{
    use HasPageWidgets;

    protected static string $resource = RecordResource::class;
}
