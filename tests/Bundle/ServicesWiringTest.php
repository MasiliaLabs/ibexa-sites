<?php

declare(strict_types=1);

namespace Masilia\IbexaSites\Tests\Bundle;

use Masilia\Bundle\IbexaSites\DependencyInjection\MasiliaIbexaSitesExtension;
use Masilia\Contracts\IbexaSites\CurrentSite;
use Masilia\Contracts\IbexaSites\SiteReader;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\Contracts\IbexaSites\SiteScope;
use Masilia\IbexaSites\DoctrineSiteRegistry;
use Masilia\IbexaSites\Runtime\CurrentSite as RuntimeCurrentSite;
use Masilia\IbexaSites\Runtime\SiteScope as RuntimeSiteScope;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/** What a package that depends on the contracts is given: the services the bundle declares for each of them. */
final class ServicesWiringTest extends TestCase
{
    private ContainerBuilder $container;

    protected function setUp(): void
    {
        $this->container = new ContainerBuilder();
        (new MasiliaIbexaSitesExtension())->load([], $this->container);
    }

    public function testEachContractThatAPackageDependsOnIsAPublicAliasOfItsImplementation(): void
    {
        $expected = [
            SiteRegistry::class => DoctrineSiteRegistry::class,
            SiteReader::class => DoctrineSiteRegistry::class,
            CurrentSite::class => RuntimeCurrentSite::class,
            SiteScope::class => RuntimeSiteScope::class,
        ];

        foreach ($expected as $contract => $implementation) {
            self::assertTrue($this->container->hasAlias($contract), $contract.' has no service');
            self::assertSame($implementation, (string) $this->container->getAlias($contract), $contract);
            self::assertTrue($this->container->getAlias($contract)->isPublic(), $contract.' is public');
        }
    }

    public function testTheScopeSwitchesOnTheEventsOfTheKernel(): void
    {
        $arguments = $this->container->getDefinition(RuntimeSiteScope::class)->getArguments();

        self::assertEquals(new Reference('event_dispatcher'), $arguments['$events']);
    }

    public function testTheSitesAreCachedInTheCacheAppUnlessThePoolIsConfigured(): void
    {
        self::assertSame('cache.app', (string) $this->container->getAlias('masilia_ibexa_sites.cache'));

        $configured = new ContainerBuilder();
        (new MasiliaIbexaSitesExtension())->load([['cache_pool' => 'cache.redis']], $configured);

        self::assertSame('cache.redis', (string) $configured->getAlias('masilia_ibexa_sites.cache'));
        self::assertEquals(new Reference('masilia_ibexa_sites.cache'), $configured->getDefinition(\Masilia\IbexaSites\Runtime\SiteSnapshot::class)->getArguments()['$cache']);
    }

    public function testTheObjectsThatHoldTheSitesAreResetBetweenTheMessagesOfAWorker(): void
    {
        foreach ([\Masilia\IbexaSites\Runtime\SiteSnapshot::class, \Masilia\IbexaSites\Runtime\DefaultSiteaccess::class] as $class) {
            self::assertTrue(is_subclass_of($class, \Symfony\Contracts\Service\ResetInterface::class), $class);
        }
    }

    public function testTheSiteLimitationIsRegisteredOnceForTheRoleEditorAndTheCheck(): void
    {
        $type = $this->container->getDefinition(\Masilia\Bundle\IbexaSites\Security\Limitation\SiteLimitationType::class);
        self::assertSame([['alias' => 'Site']], $type->getTag('ibexa.permissions.limitation_type'));

        $mapper = $this->container->getDefinition(\Masilia\Bundle\IbexaSites\Security\Limitation\SiteLimitationMapper::class);
        self::assertSame([['limitationType' => 'Site']], $mapper->getTag('ibexa.admin_ui.limitation.mapper.form'));
        self::assertSame([['limitationType' => 'Site']], $mapper->getTag('ibexa.admin_ui.limitation.mapper.value'));
    }
}
