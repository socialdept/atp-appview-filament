<?php

namespace SocialDept\AtpAppviewFilament\Support;

use Illuminate\Support\HtmlString;
use SocialDept\AtpAppview\Pds\Hosts;

/**
 * Accounts on a PDS the operator runs (atp-appview.pds.hosts), marked
 * wherever the panel shows them: a badge on the avatar, or a mark after the
 * handle when no avatar is beside it. Read from the account's stored PDS, so
 * marking a page of accounts costs no queries.
 */
final class Hosted
{
    /**
     * The host's name when this PDS is one the operator runs, null otherwise.
     */
    /**
     * Whether the account is on the hosting feature's PDS, which the operator
     * can take down. False while the feature is off.
     */
    public static function onHostingPds(string $did): bool
    {
        try {
            return \SocialDept\AtpAppview\Features\Hosting::on()
                && \SocialDept\AtpAppview\Hosting\Models\HostedAccount::query()->where('did', $did)->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    public static function host(?string $pds): ?string
    {
        if ($pds === null || $pds === '') {
            return null;
        }

        foreach (app(Hosts::class)->hosts() as $host) {
            if (strtolower(rtrim((string) $host['url'], '/')) === strtolower(rtrim($pds, '/'))) {
                return (string) (parse_url((string) $host['url'], PHP_URL_HOST) ?: $host['url']);
            }
        }

        return null;
    }

    /**
     * An avatar, badged when the account is hosted here.
     */
    /**
     * @param  string|null  $fallback  Shown when the image cannot load, such as a blob the image host cannot reach
     */
    public static function avatar(string $src, ?string $host, string $class = 'atp-avatar', ?string $fallback = null): HtmlString
    {
        return new HtmlString(view('atp-appview-filament::hosted.avatar', ['src' => $src, 'host' => $host, 'class' => $class, 'fallback' => $fallback])->render());
    }

    /**
     * The mark after a handle, or nothing when the account is hosted elsewhere.
     */
    public static function mark(?string $host): HtmlString
    {
        return new HtmlString($host === null ? '' : view('atp-appview-filament::hosted.mark', ['host' => $host])->render());
    }

    /**
     * A handle followed by the mark, as HTML that skips Filament's sanitizer,
     * which would strip the icon's SVG.
     */
    public static function handle(string $handle, ?string $host): HtmlString
    {
        return new HtmlString(e($handle).self::mark($host)->toHtml());
    }

    public static function label(string $host): string
    {
        return "Hosted on {$host}";
    }
}
