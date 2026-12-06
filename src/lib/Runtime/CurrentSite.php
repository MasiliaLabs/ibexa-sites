<?php

declare(strict_types=1);

namespace Masilia\IbexaSites\Runtime;

use Ibexa\Core\MVC\Symfony\SiteAccess\SiteAccessServiceInterface;
use Masilia\Contracts\IbexaSites\CurrentSite as CurrentSiteContract;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteReader;

/** The site that holds the siteaccess Ibexa is running in. */
final readonly class CurrentSite implements CurrentSiteContract
{
    public function __construct(private SiteAccessServiceInterface $siteAccesses, private SiteReader $sites)
    {
    }

    public function siteaccess(): ?string
    {
        $name = $this->siteAccesses->getCurrent()?->name;

        return $name === null || $name === '' ? null : $name;
    }

    public function site(): ?Site
    {
        $name = $this->siteaccess();

        return $name === null ? null : $this->sites->forSiteaccess($name);
    }
}
