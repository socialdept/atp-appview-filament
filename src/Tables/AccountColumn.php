<?php

namespace SocialDept\AtpAppviewFilament\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Model;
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
    protected function setUp(): void
    {
        parent::setUp();

        $account = fn (Model $record, HasTable $livewire) => self::did($this->getDid($record)) === null ? null : app(Accounts::class)->of(
            $this->getDid($record),
            fn () => $livewire->getTableRecords()->map(fn (Model $each) => $this->getDid($each))->all(),
        );

        $this
            ->label('Account')
            ->formatStateUsing(function (?string $state, Model $record, HasTable $livewire) use ($account) {
                $did = self::did($state);

                if ($did === null) {
                    return e((string) $state);
                }

                $known = $account($record, $livewire);

                return $known['handle'] ?? null
                    ? Hosted::handle('@'.$known['handle'], Hosted::host($known['pds']))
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
