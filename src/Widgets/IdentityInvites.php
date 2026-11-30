<?php

namespace SocialDept\AtpAppviewFilament\Widgets;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Livewire\Component;
use SocialDept\AtpAppview\Invites\Invites;
use SocialDept\AtpAppview\Invites\Models\Access;
use SocialDept\AtpAppview\Invites\Models\Invite;
use SocialDept\AtpAppviewFilament\Resources\Access\AccessResource;
use SocialDept\AtpAppviewFilament\Resources\Invites\InviteResource;
use SocialDept\AtpAppviewFilament\Support\AccountLabel;
use SocialDept\AtpAppviewFilament\Support\Hosted;

/**
 * The invite section of an identity's page: how the account got in, who
 * brought it in, whom it brought in, the codes it holds, and the actions
 * that change any of it. Opening it changes nothing, so no codes are earned
 * by looking.
 */
class IdentityInvites extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public string $did;

    private const SHOWN = 8;

    public function content(Schema $schema): Schema
    {
        $invites = app(Invites::class);
        $access = $invites->access($this->did);
        $tree = $invites->tree($this->did);
        $invitedBy = $tree->invitedBy();
        $came = $access?->invite_id ? Invite::query()->find($access->invite_id) : null;
        $invitees = $tree->invitees();
        $below = count($tree->descendants());
        $held = Invite::query()->where('owner_did', $this->did)->available()->with('redemptions')->oldest('id')->get();
        $every = config('atp-appview.auth.invites.earn_every');

        return $schema->components([
            Section::make('Invites')
                ->description(match (true) {
                    ! $invites->gated() => 'The invite gate is off. Codes still work, and accounts still earn them.',
                    $access === null => 'This account has not reached the invite gate.',
                    default => null,
                })
                ->headerActions([
                    $this->admitAction(),
                    $this->giveAction(),
                    ActionGroup::make([$this->denyAction(), $this->allowAction(), $this->revokeAction(), $this->revokeAndTakeDownAction()]),
                ])
                ->schema([
                    Grid::make(['default' => 1, 'md' => 3])->schema([
                        TextEntry::make('state')
                            ->label('Access')
                            ->state($access === null ? 'Not seen' : ucfirst($access->state))
                            ->badge()
                            ->color(match ($access?->state) {
                                Access::ADMITTED => 'success',
                                Access::REVOKED => 'danger',
                                Access::WAITING => 'warning',
                                default => 'gray',
                            })
                            ->helperText(match (true) {
                                $access?->state === Access::ADMITTED => (AccessResource::VIA[$access->via] ?? $access->via).($access->admitted_at ? ', '.$access->admitted_at->diffForHumans() : ''),
                                $access?->state === Access::WAITING => sprintf('Waiting since %s, %s', $access->created_at?->diffForHumans(), trans_choice('{1} 1 sign-in attempt|[2,*] :count sign-in attempts', max(1, (int) $access->attempts))),
                                $access?->state === Access::REVOKED => 'Revoked '.$access->revoked_at?->diffForHumans(),
                                default => null,
                            }),
                        TextEntry::make('invited_by')
                            ->label('Invited by')
                            ->state($invitedBy !== null ? AccountLabel::html($invitedBy) : ($came !== null ? 'A code held by no account' : null))
                            ->helperText($came?->code)
                            ->placeholder('No one'),
                        TextEntry::make('invites')
                            ->label('Invites')
                            ->state(match (true) {
                                $access === null || $access->state !== Access::ADMITTED => 'Only accounts let in hold codes',
                                ! $access->invites_allowed => 'Stopped',
                                $every => 'Earns a code every '.$every,
                                default => 'Given codes only',
                            })
                            ->helperText($access?->isAdmitted() ? trans_choice('{0} No codes available|{1} 1 code available|[2,*] :count codes available', $held->count()) : null),
                    ]),
                    TextEntry::make('brought_in')
                        ->label(trans_choice('{0} Brought in no one|{1} Brought in 1 account|[2,*] Brought in :count accounts', $invitees->count()).($below > $invitees->count() ? ", {$below} in the whole branch" : ''))
                        ->state($invitees->take(self::SHOWN)->map(fn (Access $invitee) => AccountLabel::html($invitee->did, $invitee->admitted_at?->diffForHumans()))->all() ?: null)
                        ->listWithLineBreaks()
                        ->helperText($invitees->count() > self::SHOWN ? sprintf('And %d more', $invitees->count() - self::SHOWN) : null)
                        ->placeholder('No one has used its codes yet'),
                    TextEntry::make('held')
                        ->label('Codes it holds')
                        ->state($held->map(fn (Invite $code) => new HtmlString(
                            '<span style="font-family:var(--mono-font-family,monospace)">'.e($code->code).'</span>'
                            .' <span style="color:var(--gray-500)">'.e(InviteResource::SOURCES[$code->source] ?? $code->source).', '.$code->uses.' of '.$code->max_uses.' used</span>'
                        ))->all() ?: null)
                        ->listWithLineBreaks()
                        ->placeholder('None available')
                        ->visible($access?->isAdmitted() ?? false),
                ]),
        ]);
    }

    public function admitAction(): Action
    {
        return Action::make('admit')
            ->label('Let in')
            ->icon('heroicon-o-check')
            ->color('success')
            ->visible(fn () => app(Invites::class)->access($this->did)?->state !== Access::ADMITTED)
            ->action(function () {
                app(Invites::class)->admit($this->did, auth()->user());
                Notification::make()->success()->title('Let in.')->send();
            });
    }

    public function giveAction(): Action
    {
        return Action::make('give')
            ->label('Give codes')
            ->icon('heroicon-o-gift')
            ->color('gray')
            ->modalDescription('Codes for this account to pass on. Given codes do not count toward what it earns.')
            ->schema([
                TextInput::make('count')->label('Codes')->integer()->minValue(1)->maxValue(50)->default(1)->required(),
                TextInput::make('uses')->label('Uses per code')->integer()->minValue(1)->maxValue(100)->default(1)->required(),
            ])
            ->visible(fn () => app(Invites::class)->access($this->did)?->isAdmitted() ?? false)
            ->action(function (array $data) {
                $given = app(Invites::class)->give($this->did, (int) $data['count'], (int) $data['uses'], auth()->user());
                Notification::make()->success()->title(trans_choice('{1} 1 code given.|[2,*] :count codes given.', $given->count()))->send();
            });
    }

    public function denyAction(): Action
    {
        return Action::make('deny')
            ->label('Stop invites')
            ->icon('heroicon-o-no-symbol')
            ->requiresConfirmation()
            ->modalDescription('The account earns no more codes, and the codes it holds are disabled.')
            ->visible(fn () => ($access = app(Invites::class)->access($this->did))?->isAdmitted() && $access->invites_allowed)
            ->action(fn () => app(Invites::class)->deny($this->did));
    }

    public function allowAction(): Action
    {
        return Action::make('allow')
            ->label('Allow invites')
            ->icon('heroicon-o-ticket')
            ->visible(fn () => ($access = app(Invites::class)->access($this->did))?->isAdmitted() && ! $access->invites_allowed)
            ->action(fn () => app(Invites::class)->allow($this->did));
    }

    public function revokeAction(): Action
    {
        return Action::make('revoke')
            ->label('Revoke access')
            ->icon('heroicon-o-x-mark')
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('The account can no longer sign in here, and cannot redeem another code.')
            ->visible(fn () => app(Invites::class)->access($this->did)?->isAdmitted() ?? false)
            ->action(fn () => app(Invites::class)->revoke($this->did, auth()->user()));
    }

    public function revokeAndTakeDownAction(): Action
    {
        return Action::make('revokeAndTakeDown')
            ->label('Revoke and take down')
            ->icon('heroicon-o-shield-exclamation')
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('The account can no longer sign in here, and is taken down on the hosting PDS.')
            ->visible(fn () => (app(Invites::class)->access($this->did)?->isAdmitted() ?? false) && Hosted::onHostingPds($this->did))
            ->action(fn () => app(Invites::class)->revoke($this->did, auth()->user(), takedown: true, reason: 'Access revoked'));
    }

    public function render(): string
    {
        return <<<'BLADE'
            <div>
                {{ $this->content }}
                <x-filament-actions::modals />
            </div>
        BLADE;
    }
}
