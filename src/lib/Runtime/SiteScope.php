<?php

declare(strict_types=1);

namespace Masilia\IbexaSites\Runtime;

use Ibexa\Core\MVC\Symfony\Event\ScopeChangeEvent;
use Ibexa\Core\MVC\Symfony\MVCEvents;
use Ibexa\Core\MVC\Symfony\SiteAccess\SiteAccessServiceInterface;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteScope as SiteScopeContract;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Switches the scope of Ibexa's configuration the way its own `SiteAccessAware` listeners do: a scope change event, then a restore
 * event, so the config resolvers answer for the site while the callback runs.
 */
final readonly class SiteScope implements SiteScopeContract
{
    public function __construct(private SiteAccessServiceInterface $siteAccesses, private EventDispatcherInterface $events)
    {
    }

    public function run(Site $site, callable $callback, ?string $siteaccess = null): mixed
    {
        $name = $siteaccess ?? $site->siteaccessNames()[0] ?? null;
        if ($name === null || !$this->siteAccesses->exists($name)) {
            return $callback();
        }

        $event = new ScopeChangeEvent($this->siteAccesses->get($name));
        $this->events->dispatch($event, MVCEvents::CONFIG_SCOPE_CHANGE);
        try {
            return $callback();
        } finally {
            $this->events->dispatch($event, MVCEvents::CONFIG_SCOPE_RESTORE);
        }
    }
}
