<?php

namespace SocialDept\AtpAppviewFilament\Tests\Feature;

use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use SocialDept\AtpAppview\Invites\Invites;
use SocialDept\AtpAppview\Invites\Models\Access;
use SocialDept\AtpAppview\Invites\Models\Invite;
use SocialDept\AtpAppviewFilament\AtpAppviewPlugin;
use SocialDept\AtpAppviewFilament\Resources\Access\AccessResource;
use SocialDept\AtpAppviewFilament\Resources\Access\Pages\ListAccess;
use SocialDept\AtpAppviewFilament\Resources\Identities\IdentityResource;
use SocialDept\AtpAppviewFilament\Resources\Invites\InviteResource;
use SocialDept\AtpAppviewFilament\Resources\Invites\Pages\ListInvites;
use SocialDept\AtpAppviewFilament\Tests\TestCase;
use SocialDept\AtpAppviewFilament\Widgets\IdentityInvites;
use SocialDept\AtpAppviewFilament\Widgets\InvitesOverview;
use SocialDept\AtpAppviewFilament\Widgets\WaitingLongest;

/**
 * The invite pages: the waitlist and the codes, their dashboard widgets, and
 * the Invites section on an identity's page.
 */
class InvitesTest extends TestCase
{
    protected Invites $invites;

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('app.name', 'Example');
        $app['config']->set('atp-appview.auth.invites.gate', true);
        $app['config']->set('atp-appview.auth.invites.admit_existing', false);
        $app['config']->set('atp-appview.auth.invites.earn_every', '14 days');
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->invites = app(Invites::class);
        DB::table('atp_identities')->insert([
            ['did' => 'did:plc:ada', 'handle' => 'ada.example.test', 'active' => true, 'updated_at' => now()],
            ['did' => 'did:plc:bea', 'handle' => 'bea.example.test', 'active' => true, 'updated_at' => now()],
        ]);
    }

    public function test_the_pages_are_in_the_plugins_group_and_open(): void
    {
        $this->assertSame('AppView', AccessResource::getNavigationGroup());
        $this->get(AccessResource::getUrl('index'))->assertOk()->assertSee('Waitlist');
        $this->get(InviteResource::getUrl('index'))->assertOk()->assertSee('Invite codes');
    }

    public function test_codes_show_their_holder_and_what_is_left_and_disable_one(): void
    {
        $given = $this->invites->give('did:plc:ada', uses: 2)->first();
        $used = $this->invites->issue();
        $this->invites->redeem($used->code, 'did:plc:bea');

        Livewire::test(ListInvites::class)
            ->assertCanSeeTableRecords([$given, $used])
            ->assertSee('ada.example.test')
            ->assertSee('Example')
            ->assertSee('0 of 2')
            ->assertSee('Used up')
            ->assertTableActionHidden('disable', $used)
            ->callTableAction('disable', $given);

        $this->assertNotNull($given->fresh()->disabled_at);
    }

    public function test_an_operator_gives_codes_and_issues_one(): void
    {
        Livewire::test(ListInvites::class)
            ->callAction('give', ['account' => 'did:plc:ada', 'count' => 3, 'uses' => 1])
            ->assertNotified('3 codes given.')
            ->callAction('issue', ['uses' => 5, 'days' => 7])
            ->assertHasNoActionErrors();

        $this->assertSame(3, Invite::query()->where('owner_did', 'did:plc:ada')->count());
        $this->assertSame(5, Invite::query()->where('source', Invite::ISSUED)->sole()->max_uses);
    }

    public function test_the_waitlist_lets_in_the_accounts_that_waited_longest(): void
    {
        $this->invites->turnedAway('did:plc:first');
        $this->travel(1)->minutes();
        $this->invites->turnedAway('did:plc:second');

        Livewire::test(ListAccess::class)
            ->assertCanSeeTableRecords(Access::query()->whereIn('did', ['did:plc:first', 'did:plc:second'])->get(), inOrder: true)
            ->callAction('admitNext', ['count' => 1])
            ->assertNotified('1 account let in.');

        $this->assertSame(Access::VIA_WAITLIST, $this->invites->access('did:plc:first')->via);
        $this->assertSame(Access::WAITING, $this->invites->access('did:plc:second')->state);
    }

    public function test_an_account_is_let_in_stopped_from_inviting_and_revoked_from_its_row(): void
    {
        $this->invites->turnedAway('did:plc:ada');
        $row = fn () => Access::query()->find('did:plc:ada');

        Livewire::test(ListAccess::class)->callTableAction('admit', $row());
        $this->assertSame(Access::ADMITTED, $row()->state);

        Livewire::test(ListAccess::class)->set('activeTab', 'admitted')
            // Without the hosting feature there is nothing to take down.
            ->assertTableActionHidden('revokeAndTakeDown', $row())
            ->callTableAction('deny', $row())
            ->callTableAction('revoke', $row());

        $this->assertFalse($row()->invites_allowed);
        $this->assertSame(Access::REVOKED, $row()->state);
    }

    public function test_the_dashboard_counts_waiting_let_in_used_and_available_codes(): void
    {
        $this->invites->turnedAway('did:plc:waiting');
        $this->invites->admit('did:plc:ada');
        $code = $this->invites->give('did:plc:ada', count: 2)->first();
        $this->invites->redeem($code->code, 'did:plc:bea');

        Livewire::test(InvitesOverview::class)
            ->assertSee('+1 in 7d')
            ->assertSee('1 by an admin')
            ->assertSee('0 new, 1 existing')
            ->assertSee('1 given')
            ->assertSee('A code every 14 days');

        Livewire::test(WaitingLongest::class)
            ->assertCanSeeTableRecords(Access::query()->whereKey('did:plc:waiting')->get());
    }

    public function test_an_identity_page_shows_how_the_account_got_in_and_whom_it_brought_in(): void
    {
        $this->invites->admit('did:plc:ada');
        $code = $this->invites->give('did:plc:ada', count: 2)->first();
        $this->invites->redeem($code->code, 'did:plc:bea');

        $this->get(IdentityResource::getUrl('view', ['record' => 'did:plc:ada']))
            ->assertOk()
            ->assertSee('Brought in 1 account')
            ->assertSee('bea.example.test')
            ->assertSee('1 code available');

        Livewire::test(IdentityInvites::class, ['did' => 'did:plc:bea'])
            ->assertSee('Invited by')
            ->assertSee('ada.example.test')
            ->assertSee($code->code);
    }

    public function test_opening_the_section_earns_nothing_and_its_actions_work(): void
    {
        config(['atp-appview.auth.invites.earn_every' => '1 day']);
        $this->invites->admit('did:plc:ada');
        $this->travel(5)->days();

        Livewire::test(IdentityInvites::class, ['did' => 'did:plc:ada'])
            ->assertSee('None available')
            ->callAction('give', ['count' => 2, 'uses' => 1])
            ->callAction('deny')
            ->callAction('revoke');

        $access = $this->invites->access('did:plc:ada');
        $this->assertSame(Access::REVOKED, $access->state);
        $this->assertSame(0, Invite::query()->where('owner_did', 'did:plc:ada')->whereNull('disabled_at')->count());
        $this->assertSame(0, Invite::query()->where('source', Invite::EARNED)->count(), 'Looking earned nothing.');
    }

    public function test_invites_can_be_left_out(): void
    {
        $panel = Filament::getPanel('admin');
        $before = $panel->getResources();

        AtpAppviewPlugin::make()->identities(false)->records(false)->lexicons(false)->blocklist(false)->failedDeliveries(false)->labelers(false)->moderation(false)->invites(false)->dashboardWidgets(false)->backfillNotice(false)->register($panel);

        $this->assertSame($before, $panel->getResources());
        $this->assertFalse(AtpAppviewPlugin::make()->invites(false)->hasInvites());
    }
}
