<?php

namespace SocialDept\AtpAppviewFilament\Widgets\Concerns;

use SocialDept\AtpAppviewFilament\Support\StatColumns;

/**
 * Lays a stats widget's cards out with StatColumns, by how many it shows.
 */
trait HasStatColumns
{
    /**
     * @return array<string, int>
     */
    protected function getColumns(): array
    {
        return StatColumns::for(count($this->getCachedStats()));
    }
}
