<?php

declare(strict_types=1);

namespace Masilia\IbexaSites\Tests\Contracts;

use Masilia\Contracts\IbexaSites\SiteInvalid;
use Masilia\Contracts\IbexaSites\SiteNotFound;
use Masilia\Contracts\IbexaSites\SiteReader;
use Masilia\Contracts\IbexaSites\SiteStatus;
use Masilia\Contracts\IbexaSites\Testing\InMemorySiteRegistry;
use Masilia\IbexaSites\Tests\Lib\SiteBuilder;
use PHPUnit\Framework\TestCase;

final class InMemorySiteRegistryTest extends TestCase
{
    public function testItIsAReaderAndReadsWhatItWasGiven(): void
    {
        $registry = new InMemorySiteRegistry(SiteBuilder::site(), SiteBuilder::site(['identifier' => 'other_group', 'siteaccesses' => []]));

        self::assertInstanceOf(SiteReader::class, $registry);
        self::assertSame(['demo_group', 'other_group'], array_map(static fn ($site): string => $site->identifier, $registry->list()));
        self::assertSame('Demo', $registry->find('demo_group')?->name);
        self::assertNull($registry->find('nope'));
        self::assertSame('demo_group', $registry->forSiteaccess('demo_fr')?->identifier);
        self::assertNull($registry->forSiteaccess('technical'));
    }

    public function testASiteIsCreatedOnceChangedAndDeleted(): void
    {
        $registry = new InMemorySiteRegistry();
        $registry->create(SiteBuilder::site());

        $registry->update(SiteBuilder::site(['name' => 'Renamed']));
        self::assertSame('Renamed', $registry->find('demo_group')?->name);
        self::assertSame(SiteStatus::Active, $registry->setStatus('demo_group', SiteStatus::Active)->status);

        $registry->delete('demo_group');
        self::assertSame([], $registry->list());
    }

    public function testAnIdentifierIsUnique(): void
    {
        $registry = new InMemorySiteRegistry(SiteBuilder::site());

        self::assertSame(['A site with this identifier exists already'], $registry->problems(SiteBuilder::site(), true));
        self::assertSame([], $registry->problems(SiteBuilder::site(), false));
        $this->expectException(SiteInvalid::class);
        $registry->create(SiteBuilder::site());
    }

    public function testWhatIsNotThereIsSaid(): void
    {
        $registry = new InMemorySiteRegistry();

        foreach ([fn () => $registry->update(SiteBuilder::site()), fn () => $registry->setStatus('nope', SiteStatus::Active), fn () => $registry->delete('nope')] as $action) {
            try {
                $action();
                self::fail('a site that is not there is not changed');
            } catch (SiteNotFound $e) {
                self::assertStringContainsString('There is no site', $e->getMessage());
            }
        }
    }
}
