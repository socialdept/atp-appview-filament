<?php

namespace SocialDept\AtpAppviewFilament\Forms;

use Closure;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use SocialDept\AtpAppview\Models\Identity;
use SocialDept\AtpAppviewFilament\AtpAppviewPlugin;
use SocialDept\AtpAppviewFilament\Support\Avatars;
use SocialDept\AtpAppviewFilament\Support\Hosted;
use SocialDept\AtpSupport\Identity as DidFormat;
use Throwable;

/**
 * A field for an Atmosphere account, with suggestions as the operator types:
 * accounts the index holds first, then the plugin's typeahead service. Each
 * shows its avatar, handle and DID, and the value is the account's DID. A
 * pasted DID is offered as it is.
 *
 *     AccountSelect::make('account')->required();
 *     AccountSelect::make('subject')->acceptTyped(fn (string $text) => str_contains($text, '.'));
 */
class AccountSelect extends Select
{
    private const LABELS = 'atp-appview-filament:account-select:';

    protected ?Closure $acceptTyped = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Account')
            ->searchable()
            ->allowHtml()
            ->searchPrompt('Type a handle, or paste a DID')
            ->searchingMessage('Searching accounts')
            ->noSearchResultsMessage('No accounts match.')
            ->searchDebounce(250)
            ->getSearchResultsUsing(fn (string $search) => $this->searchAccounts($search))
            ->getOptionLabelUsing(fn (?string $value) => $value === null ? null : (Cache::get(self::LABELS.$value) ?? self::optionLabel($value, Identity::query()->find($value)?->handle, null, null)));
    }

    /**
     * Also offer what was typed as a value of its own, when the closure
     * accepts it, for fields that take more than accounts, such as a host
     * pattern.
     */
    public function acceptTyped(?Closure $accept): static
    {
        $this->acceptTyped = $accept;

        return $this;
    }

    /**
     * @return array<string, string> Value => label
     */
    public function searchAccounts(string $search): array
    {
        $query = ltrim(trim($search), '@');

        if ($query === '') {
            return [];
        }

        // A pasted DID is the answer, so nothing else is searched.
        if (DidFormat::isDid($query)) {
            $identity = Identity::query()->find($query);

            return self::accountOptions([$query => [$identity?->handle, null, $identity?->pds]]);
        }

        $typed = $this->acceptTyped !== null && ($this->acceptTyped)(trim($search))
            ? [trim($search) => '<span>Use <strong>'.e(trim($search)).'</strong></span>']
            : [];

        $found = [];

        foreach (Identity::query()->where('handle', 'like', str_replace(['%', '_'], ['\%', '\_'], strtolower($query)).'%')->orderBy('handle')->limit(5)->get(['did', 'handle', 'pds']) as $identity) {
            $found[$identity->did] ??= [$identity->handle, null, $identity->pds];
        }

        foreach (self::suggestions($query) as $actor) {
            $found[$actor['did']] ??= [$actor['handle'], $actor['avatar'], null];
        }

        return $typed + self::accountOptions($found);
    }

    /**
     * @param  array<string, array{0: ?string, 1: ?string, 2: ?string}>  $found  DID => [handle, avatar, pds]
     * @return array<string, string>
     */
    private static function accountOptions(array $found): array
    {
        $options = [];

        foreach (array_slice($found, 0, 10, true) as $did => [$handle, $avatar, $pds]) {
            $options[$did] = self::optionLabel($did, $handle, $avatar, $pds);
            Cache::put(self::LABELS.$did, $options[$did], now()->addMinutes(30));
        }

        return $options;
    }

    /**
     * @return list<array{did: string, handle: ?string, avatar: ?string}>
     */
    private static function suggestions(string $query): array
    {
        try {
            $actors = Http::timeout(2)
                ->get(AtpAppviewPlugin::get()->getTypeahead().'/xrpc/app.bsky.actor.searchActorsTypeahead', ['q' => $query, 'limit' => 8])
                ->json('actors');
        } catch (Throwable) {
            return [];
        }

        return collect(is_array($actors) ? $actors : [])
            ->filter(fn ($actor) => is_string($actor['did'] ?? null))
            ->map(fn (array $actor) => ['did' => $actor['did'], 'handle' => $actor['handle'] ?? null, 'avatar' => $actor['avatar'] ?? null])
            ->values()
            ->all();
    }

    private static function optionLabel(string $did, ?string $handle, ?string $avatar, ?string $pds): string
    {
        $domain = (string) config('atp-appview.hosting.handle_domain');
        $host = Hosted::host($pds) ?? ($handle !== null && $domain !== '' && str_ends_with($handle, '.'.$domain) ? (string) config('atp-appview.hosting.hostname') : null);
        $name = $handle !== null ? Hosted::handle('@'.$handle, $host) : e($did);

        return '<span style="display:flex;align-items:center;gap:.625rem">'
            .Hosted::avatar($avatar ?? Avatars::placeholder($handle), $host)
            .'<span style="display:flex;flex-direction:column;min-width:0"><span>'.$name.'</span>'
            .($handle !== null ? '<span style="font-size:.75rem;color:var(--gray-500);overflow:hidden;text-overflow:ellipsis">'.e($did).'</span>' : '')
            .'</span></span>';
    }
}
