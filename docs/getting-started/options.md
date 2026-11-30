# Options

Every option is a method on the plugin, set where the panel adds it. The plugin has no config file.

```php
AtpAppviewPlugin::make()
    ->navigationGroup('AppView')   // or null for none
    ->navigationPreset(NavigationPreset::Topics)   // the pages grouped by topic
    ->dashboardWidgets(false)      // place the widgets yourself
    ->backfillNotice(false)        // no notice on every page
    ->identities(false)            // leave out a page: also records(),
                                   // lexicons(), blocklist(),
                                   // failedDeliveries(), labelers(),
                                   // moderation() and invites()
    ->recordLinks(fn (string $uri) => "https://pdsls.dev/{$uri}")
    ->typeahead('https://typeahead.example')   // account suggestions
    ->pageWidgets(ListIdentities::class, [IdentitiesOverview::class])
    ->identitySections(fn (Identity $identity) => [/* ... */])
    ->signOutUrl('/home')          // frontend mode, see Signing out
    ->signOut(false)               // logout ends the Laravel session only
```

Every page and widget is on by default, in a navigation group named `AppView`.

## The sidebar

The plugin's pages sit in one group by default, named with `navigationGroup()`. `navigationPreset(NavigationPreset::Topics)` groups them by what an operator is doing instead:

| Group | Pages |
|---|---|
| Accounts | Identities, Waitlist, Invite codes |
| Content | Records, Lexicons |
| Moderation | Moderation log, Labelers, Blocklist |
| Ingest | Failed deliveries |

The second argument renames any of them, by topic: `accounts`, `content`, `moderation` or `ingest`.

```php
use SocialDept\AtpAppviewFilament\NavigationPreset;

AtpAppviewPlugin::make()
    ->navigationPreset(NavigationPreset::Topics, ['ingest' => 'Operations']);
```

Only the plugin's pages move, so an app's own pages and groups stay where the app put them. A page the plugin leaves out, such as the labelers without atp-appview's moderation feature, leaves its group smaller, and a group with nothing in it does not show.

## Pages

`identities()`, `records()`, `lexicons()`, `blocklist()`, `failedDeliveries()`, `labelers()`, `moderation()` and `invites()` each take `false` to leave that page out. `invites(false)` also leaves out the invite rows on the dashboard and the Invites section on identity pages. `moderation(false)` leaves out the Moderation log and the ban, review and takedown actions on identity pages.

The Labelers page, the Moderation log and the moderation actions follow atp-appview's moderation feature as well. When the app leaves `Features::moderation()` out of `atp-appview.features`, they do not show, whatever the options say. The labels column on records tables goes with the feature too.

The pages sit under `/appview/` in the panel's URL space, such as `/appview/identities`.

## Dashboard widgets

With `dashboardWidgets()` on, the plugin adds its widgets to the panel's dashboard: `BackfillsWidget`, `NetworkOverview`, `IndexOverview`, `UpkeepOverview` and `CollectionsTable`, then `InvitesOverview` and `WaitingLongest` with the invite pages, all in `SocialDept\AtpAppviewFilament\Widgets`. Turn it off to place them yourself. `backfillNotice(false)` drops the notice shown at the top of every other page while a backfill runs.

## Links

An account opens its identity page, whether or not the index has it. AT-URIs link to [pds.ls](https://pds.ls) unless `recordLinks()` says otherwise. The closure gets an AT-URI and returns the URL. With `identities(false)`, accounts link out the same way, as `at://{did}`.

## Account suggestions

Fields that take an account suggest accounts as the operator types: the index first, then a typeahead service, any host of `app.bsky.actor.searchActorsTypeahead`. Set it with `typeahead()`, or `ATP_APPVIEW_FILAMENT_TYPEAHEAD`. Without either, it is Bluesky's public API, which finds the accounts Bluesky's AppView has seen.

## Your own widgets and sections

`pageWidgets()` adds widgets to the top of any of the plugin's pages, by the page's class, such as stat cards above the identities list. On a record's page, such as an identity's or a labeler's, each widget is given the record. Call it once per page.

```php
use SocialDept\AtpAppviewFilament\Resources\Identities\Pages\ListIdentities;

AtpAppviewPlugin::make()
    ->pageWidgets(ListIdentities::class, [IdentitiesOverview::class]);
```

`identitySections()` adds sections to an identity's page, between its profile and its records. The closure gets the identity and returns schema components, such as a Livewire component given the DID.

```php
use Filament\Schemas\Components\Livewire;

AtpAppviewPlugin::make()
    ->identitySections(fn (Identity $identity) => [
        Livewire::make(AccountNotes::class, ['did' => $identity->did])->key('notes-'.$identity->did),
    ]);
```

## Pieces for your own pages

The plugin's own building blocks are there for an app's pages too, so accounts and stats look the same everywhere in the panel:

| Piece | What it does |
|---|---|
| `Tables\AccountColumn` | An account in a table: avatar, handle with the hosted mark, DID, and a link to its identity page. The value is a DID, and a page's handles are read in one query. `fallback()` supplies a handle the index does not have, and `withoutAvatar()` leaves the avatar out. |
| `Forms\AccountSelect` | A field for an account, with the suggestions above. The value is a DID. `acceptTyped()` also offers what was typed, for fields that take more than accounts, such as a host pattern. |
| `Widgets\Concerns\HasStatColumns` | Lays a stats widget's cards out by how many it has, so each keeps room for a one-line description: three side by side from a 512px container, four as two across from 512px and all four from 768px. |
