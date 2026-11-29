<?php

namespace SocialDept\AtpAppviewFilament\Support;

use Closure;
use SocialDept\AtpAppview\Models\Identity;
use Throwable;

/**
 * The handle and PDS of a page of accounts, read from the index together the
 * first time a row asks, so a page costs one query however many rows it has.
 * Kept for the request.
 */
class Accounts
{
    /** @var array<string, array{handle: ?string, pds: ?string}|null> */
    protected array $known = [];

    /**
     * @param  Closure(): array<int, string|null>  $page  The DIDs on the same page, read with this one
     * @return array{handle: ?string, pds: ?string}|null Null when the index has no identity for it
     */
    public function of(string $did, Closure $page): ?array
    {
        if (! array_key_exists($did, $this->known)) {
            $dids = array_values(array_unique(array_filter([$did, ...$page()], fn ($each) => is_string($each) && str_starts_with($each, 'did:'))));

            try {
                $rows = Identity::query()->whereIn('did', $dids)->get(['did', 'handle', 'pds'])->keyBy('did');
            } catch (Throwable) {
                $rows = collect();
            }

            foreach ($dids as $each) {
                $row = $rows->get($each);
                $this->known[$each] = $row === null ? null : ['handle' => $row->handle, 'pds' => $row->pds];
            }
        }

        return $this->known[$did] ?? null;
    }
}
