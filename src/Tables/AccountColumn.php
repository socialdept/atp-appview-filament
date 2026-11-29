<?php

namespace SocialDept\AtpAppviewFilament\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Model;
use SocialDept\AtpAppview\Models\Identity;
use SocialDept\AtpAppviewFilament\Resources\Identities\IdentityResource;
use SocialDept\AtpAppviewFilament\Support\Accounts;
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

                return $known['handle'] ?? null
                    ? Hosted::handle('@'.$known['handle'], ($known['host'] ?? null) ?: Hosted::host($known['pds']))
                    : e($did);
            })
            ->html()
            ->description(fn (Model $record, HasTable $livewire) => ($account($record, $livewire)['handle'] ?? null) ? $this->getDid($record) : null)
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
