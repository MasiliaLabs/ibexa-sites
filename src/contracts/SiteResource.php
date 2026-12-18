<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSites;

/**
 * A site as a resource of a policy: what a package passes to `PermissionResolver::canUser()` so that the limitation "Site" of a role
 * (a list of identifiers of the registry) decides whether the user reaches that site.
 *
 * Every package that gives a role a function limited to some sites (cookie consent, SEO…) uses this one limitation: Ibexa keeps one type
 * per limitation name.
 */
final readonly class SiteResource
{
    public function __construct(public string $identifier)
    {
    }
}
