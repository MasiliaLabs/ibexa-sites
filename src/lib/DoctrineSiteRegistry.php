<?php

declare(strict_types=1);

namespace Masilia\IbexaSites;

use Doctrine\ORM\EntityManagerInterface;
use Masilia\Contracts\IbexaSites\Event\SiteChanged;
use Masilia\Contracts\IbexaSites\Problem;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteInvalid;
use Masilia\Contracts\IbexaSites\SiteNotFound;
use Masilia\Contracts\IbexaSites\SiteReader as SiteReaderContract;
use Masilia\Contracts\IbexaSites\SiteRegistry;
use Masilia\Contracts\IbexaSites\SiteSettings;
use Masilia\Contracts\IbexaSites\SiteStatus;
use Masilia\IbexaSites\Persistence\Entity\SiteRecord;
use Masilia\IbexaSites\Persistence\SiteReader;
use Masilia\IbexaSites\Validation\SiteValidator;
use Psr\EventDispatcher\EventDispatcherInterface;
use RuntimeException;
use Throwable;

/**
 * The registry in the database: every write is validated, kept in one transaction, and announced.
 *
 * @internal
 */
readonly class DoctrineSiteRegistry implements SiteRegistry, SiteReaderContract
{
    public function __construct(
        private EntityManagerInterface $entities,
        private SiteReader $reader,
        private SiteValidator $validator,
        private EventDispatcherInterface $events,
        private SiteSettings $settings,
    ) {
    }

    public function list(): array
    {
        return $this->reader->all();
    }

    public function find(string $identifier): ?Site
    {
        return $this->record($identifier)?->toSite();
    }

    public function forSiteaccess(string $siteaccess): ?Site
    {
        foreach ($this->list() as $site) {
            if ($site->siteaccess($siteaccess) !== null) {
                return $site;
            }
        }

        return null;
    }

    public function check(Site $site, bool $isNew): array
    {
        return $this->validator->check($site, $isNew ? $this->list() : $this->others($site->identifier), $isNew);
    }

    public function problems(Site $site, bool $isNew): array
    {
        return array_map(static fn (Problem $p): string => $p->message, array_values(array_filter($this->check($site, $isNew), static fn (Problem $p): bool => !$p->warning)));
    }

    public function create(Site $site): Site
    {
        $this->validator->validate($site, $this->list(), true);

        $record = new SiteRecord($site);
        $this->entities->persist($record);
        $this->entities->flush();
        try {
            $this->events->dispatch(new SiteChanged(null, $site));
        } catch (Throwable $e) {
            $this->entities->remove($record);
            $this->entities->flush();
            $this->announceBack($site, null);

            throw new RuntimeException(sprintf('The site "%s" was not created: %s', $site->identifier, $e->getMessage()), 0, $e);
        }

        return $site;
    }

    public function update(Site $site): Site
    {
        $record = $this->record($site->identifier) ?? throw new SiteNotFound($site->identifier);
        $before = $record->toSite();
        $this->validator->validate($site, $this->others($site->identifier), false);
        $this->keepsDefault($before, $site);

        $this->write($record, $before, $site);

        return $site;
    }

    public function setStatus(string $identifier, SiteStatus $status): Site
    {
        $record = $this->record($identifier) ?? throw new SiteNotFound($identifier);
        $before = $record->toSite();
        if ($before->status === $status) {
            return $before;
        }
        $after = $before->withStatus($status);
        // A site is only served once it is valid: the same rules as a write.
        $this->validator->validate($after, $this->others($identifier), false);
        $this->keepsDefault($before, $after);

        $this->write($record, $before, $after);

        return $after;
    }

    /**
     * Writes the change and announces it. What reacts to the announcement (the Anonymous role, say) can fail: the site must not stay
     * half changed, with its new state stored and the rest of the platform in the old one. The old state is written back and the failure goes on.
     */
    private function write(SiteRecord $record, Site $before, Site $after): void
    {
        $record->apply($after);
        $this->entities->flush();
        try {
            $this->events->dispatch(new SiteChanged($before, $after));
        } catch (Throwable $e) {
            $record->apply($before);
            $this->entities->flush();
            $this->announceBack($after, $before);

            throw new RuntimeException(sprintf('The site "%s" was not changed: %s', $after->identifier, $e->getMessage()), 0, $e);
        }
    }

    /**
     * A write was undone: say so, so that what holds a copy of the site (the cache of the run time) lets go of it. Best effort: the
     * failure that made us undo it may still be there, and it is the one the caller is told about.
     */
    private function announceBack(?Site $from, ?Site $to): void
    {
        try {
            $this->events->dispatch(new SiteChanged($from, $to));
        } catch (Throwable) {
            // The original failure is reported.
        }
    }

    public function delete(string $identifier): void
    {
        $record = $this->record($identifier) ?? throw new SiteNotFound($identifier);
        $before = $record->toSite();
        $this->keepsDefault($before, null);

        $this->entities->remove($record);
        $this->entities->flush();
        try {
            $this->events->dispatch(new SiteChanged($before, null));
        } catch (Throwable $e) {
            $this->entities->persist(new SiteRecord($before));
            $this->entities->flush();
            $this->announceBack(null, $before);

            throw new RuntimeException(sprintf('The site "%s" was not deleted: %s', $before->identifier, $e->getMessage()), 0, $e);
        }
    }

    /**
     * The siteaccess that answers when no host matches must stay served: a site that holds it cannot be disabled, deleted or lose it.
     *
     * @throws SiteInvalid
     */
    private function keepsDefault(Site $before, ?Site $after): void
    {
        $default = $this->settings->defaultSiteaccess();
        if ($default === null || !$before->status->isServed() || !in_array($default, $before->siteaccessNames(), true)) {
            return;
        }
        if ($after === null || !$after->status->isServed() || !in_array($default, $after->siteaccessNames(), true)) {
            throw new SiteInvalid([sprintf('The siteaccess "%s" of this site is the default one (it answers when no host matches): choose another default first.', $default)]);
        }
    }

    private function record(string $identifier): ?SiteRecord
    {
        return $this->entities->getRepository(SiteRecord::class)->findOneBy(['identifier' => $identifier]);
    }

    /** @return list<Site> */
    private function others(string $identifier): array
    {
        return array_values(array_filter($this->list(), static fn (Site $site): bool => $site->identifier !== $identifier));
    }
}
