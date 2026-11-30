<?php

namespace SocialDept\AtpAppviewFilament\Resources\Concerns;

use SocialDept\AtpAppviewFilament\AtpAppviewPlugin;

/**
 * The widgets an app added to the top of this page with
 * AtpAppviewPlugin::pageWidgets().
 */
trait HasPageWidgets
{
    protected function getHeaderWidgets(): array
    {
        return AtpAppviewPlugin::get()->getPageWidgets(static::class);
    }
}
