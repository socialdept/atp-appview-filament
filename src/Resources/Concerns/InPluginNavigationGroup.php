<?php

namespace SocialDept\AtpAppviewFilament\Resources\Concerns;

use SocialDept\AtpAppviewFilament\AtpAppviewPlugin;
use SocialDept\AtpAppviewFilament\NavigationPreset;
use Throwable;

/**
 * Puts a resource in the navigation group the plugin was given.
 */
trait InPluginNavigationGroup
{
    // Each resource names its topic and its place within it, as
    // `protected static string $navigationTopic` and `protected static int $topicSort`.

    public static function getNavigationGroup(): ?string
    {
        try {
            return AtpAppviewPlugin::get()->getNavigationGroupFor(static::$navigationTopic);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * With topic groups, a group's pages are spaced by tens, so the groups
     * keep their order: Accounts, Content, Moderation, Ingest.
     */
    public static function getNavigationSort(): ?int
    {
        try {
            $topics = AtpAppviewPlugin::get()->getNavigationPreset() === NavigationPreset::Topics;
        } catch (Throwable) {
            $topics = false;
        }

        return $topics
            ? [ 'accounts' => 0, 'content' => 10, 'moderation' => 20, 'ingest' => 30 ][static::$navigationTopic] + static::$topicSort
            : parent::getNavigationSort();
    }
}
