<?php

declare(strict_types=1);

namespace Masilia\IbexaSites\Tests\Lib\Runtime;

use Masilia\IbexaSites\Persistence\SettingReader;
use Masilia\IbexaSites\Persistence\SiteReader;
use Masilia\IbexaSites\Runtime\DefaultSiteaccess;
use Masilia\IbexaSites\Runtime\SiteSnapshot;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class DefaultSiteaccessTest extends TestCase
{
    private function noSites(): SiteSnapshot
    {
        $reader = $this->createMock(SiteReader::class);
        $reader->method('all')->willReturn([]);

        return new SiteSnapshot($reader, new ArrayAdapter());
    }

    private function settings(?string $value): SettingReader
    {
        $settings = $this->createMock(SettingReader::class);
        $settings->method('value')->willReturn($value);

        return $settings;
    }

    public function testTheStoredSiteaccessAnswersWhenIbexaKnowsIt(): void
    {
        $default = new DefaultSiteaccess($this->settings('technical'), $this->noSites(), new ArrayAdapter(), ['technical']);

        self::assertSame('technical', $default->name('compiled'));
    }

    public function testTheCompiledOneAnswersWhenNothingIsStoredOrTheStoredOneIsGone(): void
    {
        $sites = $this->noSites();

        self::assertSame('compiled', (new DefaultSiteaccess($this->settings(null), $sites, new ArrayAdapter(), ['technical']))->name('compiled'));
        self::assertSame('compiled', (new DefaultSiteaccess($this->settings('gone'), $sites, new ArrayAdapter(), ['technical']))->name('compiled'));
    }

    public function testWhatIsCachedExpiresAndAWorkerCanForgetIt(): void
    {
        $cache = new ArrayAdapter();
        $default = new DefaultSiteaccess($this->settings('technical'), $this->noSites(), $cache, ['technical']);
        self::assertSame('technical', $default->stored());
        self::assertEqualsWithDelta(microtime(true) + SiteSnapshot::TTL, $cache->getItem('masilia_default_siteaccess')->getMetadata()['expiry'] ?? null, 5.0);

        $cache->save($cache->getItem('masilia_default_siteaccess')->set('other'));
        self::assertSame('technical', $default->stored(), 'the memory of the request is kept');
        $default->reset();
        self::assertSame('other', $default->stored(), 'after the reset the cache is read again');
    }

    public function testAFailureIsLoggedAndTheCompiledSiteaccessAnswers(): void
    {
        $settings = $this->createMock(SettingReader::class);
        $settings->method('value')->willThrowException(new RuntimeException('no table'));
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning');

        $default = new DefaultSiteaccess($settings, $this->noSites(), new ArrayAdapter(), [], $logger);

        self::assertNull($default->stored());
        self::assertSame('compiled', $default->name('compiled'));
    }
}
