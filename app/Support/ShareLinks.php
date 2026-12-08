<?php

namespace App\Support;

/**
 * Where shared documents live. With VIEW_DOMAIN unset they are served from the
 * site itself at /v/{id}. With it set, shares move off the main domain so that
 * abusive uploads cannot get the main site flagged: each document gets its own
 * host, {id}.{view domain}, and the main site only redirects old links there.
 *
 * resources/js/share-links.js applies the same rule in the browser.
 */
class ShareLinks
{
    public static function viewDomain(): ?string
    {
        return config('app.view_domain') ?: null;
    }

    public static function mainHost(): string
    {
        return (string) parse_url(config('app.url'), PHP_URL_HOST);
    }

    /**
     * The one address a document is served from.
     *
     * Hostnames ignore case, so only an all-lowercase ID can be a subdomain.
     * Documents from before IDs became lowercase stay path-based, on the view
     * domain's apex.
     */
    public static function viewUrl(string $id, ?string $slug = null): string
    {
        $suffix = $slug === null || $slug === '' ? '' : '/'.$slug;
        $domain = self::viewDomain();

        if ($domain === null) {
            return url('/v/'.$id.$suffix);
        }

        $scheme = parse_url(config('app.url'), PHP_URL_SCHEME) ?: 'https';

        return preg_match('/^[a-z0-9]+$/', $id) === 1
            ? "{$scheme}://{$id}.{$domain}{$suffix}"
            : "{$scheme}://{$domain}/v/{$id}{$suffix}";
    }

    /**
     * A link back to the main site. Relative while shares are served from it,
     * absolute once they live on another host.
     */
    public static function mainUrl(string $path = '/'): string
    {
        return self::viewDomain() === null ? $path : rtrim(config('app.url'), '/').$path;
    }
}
