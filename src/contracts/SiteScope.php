<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSites;

/**
 * Runs code as if the request were on a site: the settings of the siteaccess (design, languages, roots, translations) are those of the
 * site while the callback runs, then the ones of the caller come back, even when the callback throws. For a worker or a command that
 * works for several sites.
 */
interface SiteScope
{
    /**
     * @template T
     *
     * @param callable():T $callback
     * @param string|null  $siteaccess The siteaccess of the site to run in; its first front siteaccess when null. When the
     *                                 site has none that Ibexa knows, the callback runs in the current scope
     *
     * @return T
     */
    public function run(Site $site, callable $callback, ?string $siteaccess = null): mixed;
}
