<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSites;

/**
 * Reading the sites: what a package that only needs to know them asks for (it does not create or change one: that is `SiteRegistry`,
 * which is a reader too). Depend on this interface when you read: a test double of it has three methods.
 */
interface SiteReader
{
    /** @return list<Site> Every site, whatever its status */
    public function list(): array;

    public function find(string $identifier): ?Site;

    /** The site that holds a siteaccess, front or admin, or null when no site does (a siteaccess of the project's YAML) */
    public function forSiteaccess(string $siteaccess): ?Site;
}
