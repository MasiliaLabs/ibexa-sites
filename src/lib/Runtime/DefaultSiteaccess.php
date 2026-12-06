<?php

declare(strict_types=1);

namespace Masilia\IbexaSites\Runtime;

use Masilia\IbexaSites\Persistence\SettingReader;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Service\ResetInterface;
use Throwable;

/**
 * The siteaccess that answers when no host matches: the one chosen in the registry when it is still there, the project's own
 * ("default_siteaccess" of the YAML) otherwise. Read once per request from a cache, and never failing.
 *
 * @internal
 */
final class DefaultSiteaccess implements ResetInterface
{
    public const string SETTING = 'default_siteaccess';
    private const string KEY = 'masilia_default_siteaccess';

    private ?string $stored = null;
    private bool $loaded = false;

    /** @param list<string> $static ibexa.site_access.list */
    public function __construct(
        private readonly SettingReader $settings,
        private readonly SiteSnapshot $sites,
        private readonly CacheItemPoolInterface $cache,
        #[Autowire(param: 'ibexa.site_access.list')]
        private readonly array $static,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public function reset(): void
    {
        $this->loaded = false;
        $this->stored = null;
    }

    /** The name Ibexa uses as its default: the chosen one if it still exists, else the one the YAML gives. */
    public function name(string $compiled): string
    {
        $stored = $this->stored();

        return $stored !== null && (in_array($stored, $this->static, true) || $this->sites->bySiteaccess($stored) !== null) ? $stored : $compiled;
    }

    public function stored(): ?string
    {
        if ($this->loaded) {
            return $this->stored;
        }
        $this->loaded = true;
        try {
            $item = $this->cache->getItem(self::KEY);
            if (!$item->isHit()) {
                $this->cache->save($item->set($this->settings->value(self::SETTING) ?? '')->expiresAfter(SiteSnapshot::TTL));
            }
            $value = (string) $item->get();

            return $this->stored = $value === '' ? null : $value;
        } catch (Throwable $e) {
            $this->logger?->warning('masilia/ibexa-sites: the default siteaccess could not be read, the compiled one answers: {message}', ['message' => $e->getMessage(), 'exception' => $e]);

            return $this->stored = null;
        }
    }

    public function invalidate(): void
    {
        $this->loaded = false;
        try {
            $this->cache->deleteItem(self::KEY);
        } catch (Throwable) {
            // Nothing cached to forget.
        }
    }
}
