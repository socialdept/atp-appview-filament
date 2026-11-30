<?php

namespace SocialDept\AtpAppviewFilament\Resources\Labelers\Pages;

use Filament\Resources\Pages\ListRecords;
use SocialDept\AtpAppviewFilament\Resources\Concerns\HasPageWidgets;
use SocialDept\AtpAppviewFilament\Resources\Labelers\LabelerResource;

class ListLabelers extends ListRecords
{
    use HasPageWidgets;

    protected static string $resource = LabelerResource::class;
}
