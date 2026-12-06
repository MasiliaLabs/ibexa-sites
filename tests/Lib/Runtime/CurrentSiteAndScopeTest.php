<?php

declare(strict_types=1);

namespace Masilia\IbexaSites\Tests\Lib\Runtime;

use ArrayObject;
use Ibexa\Core\MVC\Symfony\Event\ScopeChangeEvent;
use Ibexa\Core\MVC\Symfony\MVCEvents;
use Ibexa\Core\MVC\Symfony\SiteAccess;
use Ibexa\Core\MVC\Symfony\SiteAccess\SiteAccessServiceInterface;
use Masilia\Contracts\IbexaSites\Testing\InMemorySiteRegistry;
use Masilia\IbexaSites\Runtime\CurrentSite;
use Masilia\IbexaSites\Runtime\SiteScope;
use Masilia\IbexaSites\Tests\Lib\SiteBuilder;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final class CurrentSiteAndScopeTest extends TestCase
{
    /** @param list<string> $known */
    private function siteAccesses(?string $current, array $known = ['demo', 'demo_fr']): SiteAccessServiceInterface
    {
        $service = $this->createMock(SiteAccessServiceInterface::class);
        $service->method('getCurrent')->willReturn($current === null ? null : new SiteAccess($current));
        $service->method('exists')->willReturnCallback(static fn (string $name): bool => in_array($name, $known, true));
        $service->method('get')->willReturnCallback(static fn (string $name): SiteAccess => new SiteAccess($name));

        return $service;
    }

    public function testTheCurrentSiteIsTheOneThatHoldsTheCurrentSiteaccess(): void
    {
        $registry = new InMemorySiteRegistry(SiteBuilder::site());

        $current = new CurrentSite($this->siteAccesses('demo_fr'), $registry);
        self::assertSame('demo_fr', $current->siteaccess());
        self::assertSame('demo_group', $current->site()?->identifier);
    }

    public function testThereIsNoSiteWithoutASiteaccessOrForOneOfTheYaml(): void
    {
        $registry = new InMemorySiteRegistry(SiteBuilder::site());

        self::assertNull((new CurrentSite($this->siteAccesses(null), $registry))->siteaccess());
        self::assertNull((new CurrentSite($this->siteAccesses(null), $registry))->site());
        self::assertSame('technical', (new CurrentSite($this->siteAccesses('technical'), $registry))->siteaccess());
        self::assertNull((new CurrentSite($this->siteAccesses('technical'), $registry))->site());
    }

    /** @return array{0: SiteScope, 1: ArrayObject<int, array{string, string}>} */
    private function scope(array $known = ['demo', 'demo_fr']): array
    {
        $seen = new ArrayObject();
        $events = $this->createMock(EventDispatcherInterface::class);
        $events->method('dispatch')->willReturnCallback(static function (object $event, ?string $name = null) use ($seen): object {
            $seen[] = [$name, $event instanceof ScopeChangeEvent ? $event->getSiteAccess()->name : ''];

            return $event;
        });

        return [new SiteScope($this->siteAccesses('technical', $known), $events), $seen];
    }

    public function testTheCallbackRunsInTheScopeOfTheSiteAndTheCallersScopeComesBack(): void
    {
        [$scope, $seen] = $this->scope();

        $result = $scope->run(SiteBuilder::site(), static fn (): string => 'done');

        self::assertSame('done', $result);
        self::assertSame([[MVCEvents::CONFIG_SCOPE_CHANGE, 'demo'], [MVCEvents::CONFIG_SCOPE_RESTORE, 'demo']], $seen->getArrayCopy(), 'the first front siteaccess');
    }

    public function testAGivenSiteaccessIsUsedAndTheScopeIsRestoredWhenTheCallbackFails(): void
    {
        [$scope, $seen] = $this->scope();

        try {
            $scope->run(SiteBuilder::site(), static fn () => throw new RuntimeException('boom'), 'demo_fr');
            self::fail('the failure goes on');
        } catch (RuntimeException $e) {
            self::assertSame('boom', $e->getMessage());
        }

        self::assertSame([[MVCEvents::CONFIG_SCOPE_CHANGE, 'demo_fr'], [MVCEvents::CONFIG_SCOPE_RESTORE, 'demo_fr']], $seen->getArrayCopy());
    }

    public function testASiteIbexaDoesNotKnowRunsTheCallbackWhereItIs(): void
    {
        [$scope, $seen] = $this->scope([]);

        self::assertSame(7, $scope->run(SiteBuilder::site(), static fn (): int => 7));
        self::assertSame(7, $scope->run(SiteBuilder::site(['siteaccesses' => []]), static fn (): int => 7));
        self::assertCount(0, $seen);
    }
}
