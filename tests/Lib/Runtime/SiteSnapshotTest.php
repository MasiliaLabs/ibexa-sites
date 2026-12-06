<?php

declare(strict_types=1);

namespace Masilia\IbexaSites\Tests\Lib\Runtime;

use Masilia\IbexaSites\Persistence\SiteReader;
use Masilia\IbexaSites\Runtime\SiteSnapshot;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class SiteSnapshotTest extends TestCase
{
    use SitesFixture;

    public function testOnlyTheServedSitesAreKnownAndTheirSiteaccessesAreFound(): void
    {
        $snapshot = $this->snapshot();

        self::assertSame(['blog_group', 'demo_group'], array_map(static fn ($site): string => $site->identifier, $snapshot->active()));
        self::assertSame(['fre-FR', 'eng-GB'], $snapshot->bySiteaccess('demo_fr')[1]->languages ?? null);
        self::assertSame('blog-ar.example.org', $snapshot->bySiteaccess('blog_ar')[1]->host ?? null);
        self::assertNull($snapshot->bySiteaccess('off'), 'a disabled site has no siteaccess');
        self::assertNull($snapshot->bySiteaccess('site'));
    }

    public function testTheDatabaseIsReadOnceThenTheCacheAnswersUntilItIsInvalidated(): void
    {
        $reader = $this->createMock(SiteReader::class);
        $reader->expects(self::exactly(2))->method('all')->willReturn(self::sites());
        $cache = new ArrayAdapter();

        $first = new SiteSnapshot($reader, $cache);
        $first->active();
        $first->active();
        // Another request: the cache answers.
        self::assertCount(2, (new SiteSnapshot($reader, $cache))->active());
        // A write: the next read goes back to the database.
        $first->invalidate();
        self::assertCount(2, $first->active());
    }

    public function testNothingBreaksWhenTheDatabaseCannotBeRead(): void
    {
        $reader = $this->createMock(SiteReader::class);
        $reader->method('all')->willThrowException(new RuntimeException('no table masilia_site'));

        $snapshot = new SiteSnapshot($reader, new ArrayAdapter());

        self::assertSame([], $snapshot->active());
        self::assertNull($snapshot->bySiteaccess('demo'));
    }

    public function testWhatIsCachedExpiresEvenWhenNobodyInvalidatedIt(): void
    {
        $cache = new ArrayAdapter();
        $reader = $this->createMock(SiteReader::class);
        $reader->method('all')->willReturn(self::sites());

        (new SiteSnapshot($reader, $cache))->active();
        $expiry = $cache->getItem('masilia_sites_active')->getMetadata()['expiry'] ?? null;

        self::assertEqualsWithDelta(microtime(true) + SiteSnapshot::TTL, $expiry, 5.0, 'a server that missed a write catches up within the hour');
    }

    public function testAWorkerLetsGoOfWhatItKnowsBetweenTwoMessages(): void
    {
        $cache = new ArrayAdapter();
        $reader = $this->createMock(SiteReader::class);
        $reader->method('all')->willReturn(self::sites());
        $snapshot = new SiteSnapshot($reader, $cache);
        self::assertCount(2, $snapshot->active());

        // Another process writes a site: it empties the cache, this one still has its copy in memory.
        $cache->deleteItem('masilia_sites_active');
        $cache->save($cache->getItem('masilia_sites_active')->set([]));
        self::assertCount(2, $snapshot->active(), 'the memory of the request is kept');

        $snapshot->reset();
        self::assertCount(0, $snapshot->active(), 'after the reset the cache is read again');
    }

    public function testTheReasonTheSitesCannotBeReadIsLogged(): void
    {
        $reader = $this->createMock(SiteReader::class);
        $reader->method('all')->willThrowException(new RuntimeException('connection refused'));
        $messages = [];
        $logger = $this->createMock(LoggerInterface::class);
        $logger->method('warning')->willReturnCallback(static function (string $message, array $context) use (&$messages): void {
            $messages[] = $context['message'] ?? '';
        });

        self::assertSame([], (new SiteSnapshot($reader, new ArrayAdapter(), $logger))->active());
        self::assertSame(['connection refused'], $messages);
    }
}
