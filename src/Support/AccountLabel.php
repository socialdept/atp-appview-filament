<?php

namespace SocialDept\AtpAppviewFilament\Support;

use Illuminate\Support\HtmlString;
use SocialDept\AtpAppview\Models\Identity;
use SocialDept\AtpAppviewFilament\Resources\Identities\IdentityResource;

/**
 * An account outside a table, as the account column shows it: the handle
 * with the hosted mark, the DID under it, linked to the identity page.
 */
final class AccountLabel
{
    public static function html(string $did, ?string $suffix = null): HtmlString
    {
        $identity = Identity::query()->find($did, ['did', 'handle', 'pds']);
        $name = $identity?->handle ? Hosted::handle('@'.$identity->handle, Hosted::host($identity->pds)) : e($did);
        $url = e(IdentityResource::getUrl('view', ['record' => $did]));

        return new HtmlString(
            '<a href="'.$url.'" style="display:inline-flex;flex-direction:column">'
            .'<span class="fi-link" style="font-weight:500">'.$name.($suffix ? ' <span style="color:var(--gray-500);font-weight:400">'.e($suffix).'</span>' : '').'</span>'
            .($identity?->handle ? '<span style="font-size:.75rem;color:var(--gray-500)">'.e($did).'</span>' : '')
            .'</a>'
        );
    }
}
