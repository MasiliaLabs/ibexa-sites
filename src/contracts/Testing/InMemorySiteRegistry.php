<?php

declare(strict_types=1);

namespace Masilia\Contracts\IbexaSites\Testing;

use Masilia\Contracts\IbexaSites\Problem;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteInvalid;
use Masilia\Contracts\IbexaSites\SiteNotFound;
use Masilia\Contracts\IbexaSites\SiteReader;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\Contracts\IbexaSites\SiteStatus;

/**
 * A registry kept in memory, for the tests of a package that reads or changes sites: it holds the sites it is given and knows the one
 * rule a test can count on, that an identifier is unique. It does not check hosts, languages or designs (that is the real registry's
 * validation), and it dispatches no event.
 */
final class InMemorySiteRegistry implements SiteRegistry, SiteReader
{
    /** @var array<string, Site> */
    private array $sites = [];

    public function __construct(Site ...$sites)
    {
        foreach ($sites as $site) {
            $this->sites[$site->identifier] = $site;
        }
    }

    public function list(): array
    {
        return array_values($this->sites);
    }

    public function find(string $identifier): ?Site
    {
        return $this->sites[$identifier] ?? null;
    }

    public function forSiteaccess(string $siteaccess): ?Site
    {
        foreach ($this->sites as $site) {
            if ($site->siteaccess($siteaccess) !== null) {
                return $site;
            }
        }

        return null;
    }

    public function check(Site $site, bool $isNew): array
    {
        return $isNew && isset($this->sites[$site->identifier]) ? [new Problem('identifier', 'A site with this identifier exists already')] : [];
    }

    public function problems(Site $site, bool $isNew): array
    {
        return array_map(static fn (Problem $problem): string => $problem->message, $this->check($site, $isNew));
    }

    public function create(Site $site): Site
    {
        $problems = $this->check($site, true);
        if ($problems !== []) {
            throw SiteInvalid::fromProblems($problems);
        }

        return $this->sites[$site->identifier] = $site;
    }

    public function update(Site $site): Site
    {
        isset($this->sites[$site->identifier]) || throw new SiteNotFound($site->identifier);

        return $this->sites[$site->identifier] = $site;
    }

    public function setStatus(string $identifier, SiteStatus $status): Site
    {
        return $this->sites[$identifier] = ($this->sites[$identifier] ?? throw new SiteNotFound($identifier))->withStatus($status);
    }

    public function delete(string $identifier): void
    {
        isset($this->sites[$identifier]) || throw new SiteNotFound($identifier);
        unset($this->sites[$identifier]);
    }
}
