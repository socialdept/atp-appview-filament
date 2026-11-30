<?php

namespace SocialDept\AtpAppviewFilament\Resources\Blocks\Pages;

use Filament\Resources\Pages\ListRecords;
use SocialDept\AtpAppviewFilament\Resources\Blocks\BlockResource;
use SocialDept\AtpAppviewFilament\Resources\Concerns\HasPageWidgets;

class ListBlocks extends ListRecords
{
    use HasPageWidgets;

    protected static string $resource = BlockResource::class;
}
