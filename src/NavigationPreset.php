<?php

namespace SocialDept\AtpAppviewFilament;

/**
 * How the plugin's pages sit in the sidebar.
 *
 * - Single: every page in one group, named with navigationGroup().
 * - Topics: the pages grouped by what an operator is doing. Accounts holds
 *   identities, the waitlist and invite codes. Content holds records and
 *   lexicons. Moderation holds the moderation log, labelers and the
 *   blocklist. Ingest holds failed deliveries.
 */
enum NavigationPreset
{
    case Single;
    case Topics;
}
