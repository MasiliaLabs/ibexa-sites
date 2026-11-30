<?php

declare(strict_types=1);

namespace Masilia\IbexaSites\Runtime;

use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Ibexa\Core\MVC\Exception\ParameterNotFoundException;
use Ibexa\Core\MVC\Symfony\Configuration\VersatileScopeInterface;
use Ibexa\Core\MVC\Symfony\SiteAccess;
use Ibexa\Core\MVC\Symfony\SiteAccess\SiteAccessAware;
use Masilia\Contracts\IbexaSites\Site;
use Masilia\Contracts\IbexaSites\SiteAccessDefinition;

/**
 * The settings of the siteaccesses of the active sites that the registry sets: the languages, the directory of the files and the session of each siteaccess (fronts and
 * admins), and for the fronts the root of the tree, the design, the siteaccesses of the translations and the layout of
 * masilia/ibexa-blocks. Everything else comes from the groups of the siteaccess (see DynamicSiteAccessProvider), so
 * this answers "not found" for it, and for every siteaccess the project declares: they are the static resolvers' business.
 *
 * @internal
 */
final class RegistryConfigResolver implements ConfigResolverInterface, SiteAccessAware, VersatileScopeInterface
{
    private ?SiteAccess $siteAccess = null;

    /** The scope Ibexa moved to for a while (a preview of another site, a worker): it comes before the siteaccess of the request. */
    private ?string $defaultScope = null;
    private string $defaultNamespace = 'ibexa.site_access.config';

    public function __construct(private readonly SiteSnapshot $sites)
    {
    }

    public function setSiteAccess(?SiteAccess $siteAccess = null): void
    {
        $this->siteAccess = $siteAccess;
        $this->defaultScope = null;
    }

    public function getDefaultScope(): string
    {
        if ($this->defaultScope !== null) {
            return $this->defaultScope;
        }

        return $this->siteAccess instanceof SiteAccess ? $this->siteAccess->name : '';
    }

    /** What `ConfigScopeListener` calls when Ibexa changes the scope of the configuration (and again to restore it). */
    public function setDefaultScope(string $scope): void
    {
        $this->defaultScope = $scope;
    }

    public function getParameter(string $paramName, ?string $namespace = null, ?string $scope = null)
    {
        $scope ??= $this->defaultScope ?? $this->siteAccess?->name;
        $value = null;
        if ($scope !== null) {
            $found = $this->sites->bySiteaccess($scope);
            if ($found !== null) {
                [$site, $definition] = $found;
                $value = $this->answer($site, $definition, $site->isAdmin($scope), $paramName, $namespace);
            } else {
                // The scope can be the group of a site too (what the siteaccesses of the site share).
                $site = $this->sites->byIdentifier($scope);
                $value = $site === null ? null : $this->answer($site, null, false, $paramName, $namespace);
            }
        }
        if ($value === null) {
            throw new ParameterNotFoundException($paramName, $namespace ?? $this->defaultNamespace, [$scope]);
        }

        return $value;
    }

    /** What the registry sets for a site: null when it does not set it (the groups, then the project's defaults, answer). */
    private function answer(Site $site, ?SiteAccessDefinition $definition, bool $isAdmin, string $paramName, ?string $namespace): mixed
    {
        if ($namespace === 'masilia_ibexa_sites') {
            return match ($paramName) {
                'site_name' => $site->name,
                'site_url' => $isAdmin || $site->siteaccesses === [] ? null : 'https://'.$site->siteaccesses[0]->host,
                'site_email' => $site->email,
                'site_address' => $site->address,
                default => null,
            };
        }
        if ($namespace === 'masilia_editorial_toolbox') {
            return $paramName === 'admin_siteaccess' && !$isAdmin ? ($site->adminSiteaccesses[0]->name ?? $site->adminSiteaccess) : null;
        }
        if (($namespace ?? $this->defaultNamespace) !== $this->defaultNamespace) {
            return $namespace === 'masilia_ibexa_blocks' && $paramName === 'layout_remote_id' && !$isAdmin ? $site->layoutRemoteId : null;
        }
        // What the files and the session of a site are the same for its fronts, its admins and its group.
        if ($paramName === 'var_dir') {
            return $site->varDir;
        }
        if ($paramName === 'session') {
            return $site->sessionCookieDomain === null ? null : ['name' => 'IBX_SESSION_ID_'.md5($site->identifier), 'cookie_domain' => $site->sessionCookieDomain];
        }
        if ($paramName === 'languages') {
            return $definition?->languages;
        }
        if ($isAdmin) {
            return null;
        }

        return match ($paramName) {
            'content.tree_root.location_id' => $site->rootLocationId,
            'design' => $site->design,
            'translation_siteaccesses' => $site->siteaccessNames(),
            default => null,
        };
    }

    public function hasParameter(string $paramName, ?string $namespace = null, ?string $scope = null): bool
    {
        try {
            $this->getParameter($paramName, $namespace, $scope);

            return true;
        } catch (ParameterNotFoundException) {
            return false;
        }
    }

    public function setDefaultNamespace(string $defaultNamespace): void
    {
        $this->defaultNamespace = $defaultNamespace;
    }

    public function getDefaultNamespace(): string
    {
        return $this->defaultNamespace;
    }
}
