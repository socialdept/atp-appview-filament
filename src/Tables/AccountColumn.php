<?php

namespace SocialDept\AtpAppviewFilament\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use SocialDept\AtpAppview\Models\Identity;
use SocialDept\AtpAppviewFilament\Resources\Identities\IdentityResource;
use SocialDept\AtpAppviewFilament\Support\Accounts;
use SocialDept\AtpAppviewFilament\Support\Avatars;
use SocialDept\AtpAppviewFilament\Support\Hosted;

/**
 * An account in a table: its handle with the hosted mark, its DID under it,
 * and a link to its identity page. The column's value is the DID, and the
 * handles of a page are read from the index in one query. A value that is
 * not a DID, such as a host pattern, shows as it is.
 *
 *     AccountColumn::make('did')->label('Account');
 *     AccountColumn::make('owner_did')->label('Held by')->placeholder('The app');
 */
class AccountColumn extends TextColumn
{
    protected ?\Closure $fallback = null;

    protected bool $avatars = true;

    /**
     * Leave out the avatar, for narrow places.
     */
    public function withoutAvatar(bool $condition = true): static
    {
        $this->avatars = ! $condition;

        return $this;
    }

    /**
     * What to show when the index has no handle for the account, such as a
     * labeler's from its profile: fn (Model $record): array{handle?: ?string, pds?: ?string, host?: ?string}.
     * The PDS decides the hosted mark, or `host` names it outright, for accounts
     * known to be on a PDS the operator runs.
     */
    public function fallback(?\Closure $account): static
    {
        $this->fallback = $account;

        return $this;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $account = function (Model $record, HasTable $livewire): ?array {
            if (self::did($this->getDid($record)) === null) {
                return null;
            }

            // A row that is the identity itself needs no lookup.
            $known = $record instanceof Identity && $this->getName() === 'did'
                ? ['handle' => $record->handle, 'pds' => $record->pds]
                : app(Accounts::class)->of($this->getDid($record), fn () => $livewire->getTableRecords()->map(fn (Model $each) => $this->getDid($each))->all());

            if (($known['handle'] ?? null) === null && $this->fallback !== null) {
                $other = (array) ($this->fallback)($record);
                $known = ['handle' => $other['handle'] ?? null, 'pds' => $known['pds'] ?? $other['pds'] ?? null, 'host' => $other['host'] ?? null];
            }

            return $known;
        };

        $this
            ->label('Account')
            ->formatStateUsing(function (?string $state, Model $record, HasTable $livewire) use ($account) {
                $did = self::did($state);

                if ($did === null) {
                    return e((string) $state);
                }

                $known = $account($record, $livewire);
                $handle = $known['handle'] ?? null;
                $host = ($known['host'] ?? null) ?: Hosted::host($known['pds'] ?? null);

                // Avatar, handle and DID in one row the table cannot squeeze.
                $avatar = $this->avatars
                    ? (string) Hosted::avatar(
                        app(Avatars::class)->of($did, fn () => $livewire->getTableRecords()->map(fn (Model $each) => self::did($this->getDid($each)))->filter()->values()->all()) ?? Avatars::placeholder($handle),
                        $host,
                        fallback: Avatars::placeholder($handle),
                    )
                    : '';

                return new HtmlString('<span class="atp-account">'.$avatar.'<span class="atp-account-text">'
                    .($handle !== null
                        ? '<span class="atp-account-handle">'.Hosted::handle('@'.$handle, $host).'</span><span class="atp-account-did">'.e($did).'</span>'
                        : '<span class="atp-account-handle">'.e($did).'</span>')
                    .'</span></span>');
            })
            ->html()
            ->url(fn (Model $record) => ($did = self::did($this->getDid($record))) === null ? null : IdentityResource::linkTo($did));
    }

    protected function getDid(Model $record): ?string
    {
        $value = data_get($record, $this->getName());

        return is_string($value) ? $value : null;
    }

    private static function did(?string $value): ?string
    {
        return is_string($value) && str_starts_with($value, 'did:') ? $value : null;
    }
}
