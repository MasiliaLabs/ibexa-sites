# Changelog

All notable changes to `masilia/ibexa-sites` are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/) (before 1.0, a minor version may contain breaking changes).

## [Unreleased]

## [1.1.0] - 2026-12-18

### Added
- The limitation **Site** of a role, for every package that gives a function limited to some sites of the registry (cookie consent, SEO…): its type, its mapper in the role editor and the block that shows its value. Ibexa keeps one limitation type per name, so it lives here and the packages share it. A package checks a site with `Masilia\Contracts\IbexaSites\SiteResource` (`PermissionResolver::canUser('module', 'function', new SiteResource($site->identifier))`).

### Changed
- The package refuses (`conflict`) `masilia/ibexa-consent` older than 1.1, which registers a limitation of the same name of its own: with both, one of the two would be the one Ibexa uses and the other would fail to check its sites. Update the two together.
- The CI uses `masilia/ibexa-dev-tools` 1.0.7, which ignores the ten advisories of `api-platform/core` 4.1 that `ibexa/rest` pins (Composer refused to resolve otherwise); the job of the admin scripts ignores them too.

## [1.0.0] - 2026-12-06

First stable version. What a project and the packages that depend on the sites can rely on, and what the next 1.x keep: the contracts (`src/contracts`: `SiteRegistry`, `SiteReader`, `CurrentSite`, `SiteScope`, the value objects and the events), the settings the registry answers (`masilia_ibexa_sites.site_name`, `site_url`, `site_email`, `site_address`, and Ibexa's own `design`, `languages`, `content.tree_root.location_id`, `translation_siteaccesses`, `var_dir`, `session`), the policies, the console commands and the JSON of a site. The classes of `src/lib` and `src/bundle` are `@internal`. See [UPGRADE.md](UPGRADE.md) to move from 0.4.

### Removed
- **Breaking:** the registry no longer answers `masilia_ibexa_blocks.layout_remote_id` nor `masilia_editorial_toolbox.admin_siteaccess`. Those packages read the layout and the admin siteaccess of the site themselves, through `CurrentSite` (`masilia/ibexa-blocks` 0.13, `masilia/editorial-toolbox` 1.0): the package that owns a setting reads where it comes from, and this one has no knowledge of the others. The package refuses (`conflict`) an older `masilia/ibexa-blocks` or `masilia/editorial-toolbox`, which would have lost the value without a word.

### Changed
- **Breaking:** requires `masilia/ibexa-admin-kit` `^1.0` (it was `^0.2`). Update the two together. The admin scripts import the kit from its entry points; nothing changes on the page.
- Requires PHP `^8.3` (it was `>=8.3`, which also allowed PHP 9). The tools of the CI come from Packagist (`masilia/ibexa-dev-tools` `^1.0`: no `repositories` entry is left), the shared workflows are pinned to a tag, and the tests of the admin scripts run against the kit that Composer resolves, not a clone of it. The comparison with the previous version (`roave/backward-compatibility-check`) now stops a release that breaks without saying so.
- Docs: the update of the Anonymous role when a site is activated or disabled is made with the permissions of the system, not of the editor: that is on purpose, and the README says so.

## [0.4.0] - 2026-12-06

The contracts a package that depends on the sites needs are now written down (`SiteReader`, `CurrentSite`, `SiteScope`, a registry for tests). Additive: nothing to change in a project.

### Changed
- What the run time caches (the sites, the default siteaccess) expires after an hour even when nobody emptied it, is let go between the messages of a worker (`messenger:consume` no longer keeps a site that was changed), and the reason is logged when the database or the cache cannot be read (it was swallowed).
- The migrations no longer use `getDatabasePlatform()->getName()` (removed in DBAL 4) nor `ADD COLUMN IF NOT EXISTS` (MariaDB only): they work on MySQL as well as MariaDB, can be replayed, and tell a project on another database that the package keeps its tables for MySQL and MariaDB only. Nothing to run again.
- A site whose creation or deletion cannot be announced (the Anonymous role refused it, say) is no longer left half done: it is not kept (created) or comes back (deleted), as a change already was, and the way back is announced so that the caches let go of it.

### Added
- `SiteReader` (`list()`, `find()`, `forSiteaccess()`): the contract for a package that only reads sites, a service of its own. `DoctrineSiteRegistry` implements it too; `SiteRegistry` is unchanged, so a double of it keeps working.
- `CurrentSite` (`site()`, `siteaccess()`): the site of the request or command that is running. Packages had each written the loop that finds it.
- `SiteScope` (`run($site, $callback, $siteaccess = null)`): runs code in the scope of a site and restores the caller's, even on an exception (it was written in `ibexa-form`).
- `SiteAccessDefinition::url()` and `language()`.
- `Masilia\Contracts\IbexaSites\Testing\InMemorySiteRegistry`: a registry for the tests of a package that reads or changes sites.
- `masilia_ibexa_sites.cache_pool`: the cache pool that holds the sites as the run time reads them (`cache.app` by default). Servers that share a project must share it.
- The README says what is promised beyond the PHP contracts: the settings answered for a site, the policies and the JSON of a site.

## [0.3.2] - 2026-11-30

### Fixed
- **0.3.1 breaks every request** ("Attempted to load class RegistryMatcher from namespace Ibexa\Core\MVC\Symfony\SiteAccess\Matcher\..."): an automatic code rewrite turned the name of the siteaccess matcher into a bare `::class`, which lost the leading backslash that tells Ibexa it is a full class name. The name is whole again, and a test keeps it. **Skip 0.3.1; use 0.3.2.**

## [0.3.1] - 2026-11-30

### Fixed
- The resolver of the registry follows a change of scope (`VersatileScopeInterface`: Ibexa's own resolvers do, and `ConfigScopeListener` calls it when a preview of another site or a worker moves the configuration to another siteaccess). It used to keep answering for the siteaccess of the request, so the name, email, url, address, design, root and languages of the site came from the admin the person was in. A scope asked for by name was always right.

### Changed
- The classes of the library (`src/lib`) and of the bundle (`src/bundle`) are marked `@internal`, with the exception of the bundle class: what a project can rely on is the contracts, the configuration, the console commands, the routes and the Twig functions, as it always was. Nothing changes at run time.
- The release workflow compares the version with the previous one (`roave/backward-compatibility-check`) and reports what it finds; it never stops a release.
- PHPStan refuses an import of a class of another Masilia package (the rule of the layers of `masilia/ibexa-dev-tools` 0.2): a package uses another through its contracts. `masilia/ibexa-dev-tools` is `^0.2`.
- The code is formatted by PHP CS Fixer and refactored by Rector with the presets of `masilia/ibexa-dev-tools` (`@Symfony`, PHP 8.3, typed constants, attributes of Symfony), and the CI checks both. No behaviour changes.
- PHPStan runs at level 8 with the strict rules (the shared configuration of `masilia/ibexa-dev-tools`, a development dependency), with no baseline. The one remark that stays is explained in `phpstan.neon.dist`: the dynamic siteaccess provider implements an interface that Ibexa marks `@internal`. Unneeded casts are gone, the types of three lists are right (`warning` in the API errors, `list<string>`). No behaviour changes.

## [0.3.0] - 2026-11-26

### Changed
- **Breaking:** requires `masilia/ibexa-admin-kit` `^0.2` (it was `^0.1`); update the two together, see [UPGRADE.md](UPGRADE.md).
- The entry of the **Admin** menu is **Sites manager** (was "Sites"); in French, "Gestionnaire de sites". The title of the page (heading, breadcrumb and browser tab) is the same; the heading of the table stays "Sites".
- Admin: the page is built on the components and the page template of `masilia/ibexa-admin-kit` (alerts, the error row, the button of the filter bar, the providers, the grey text, the page skeleton): no `ibexa-*` class is written here any more. The grey text is a little smaller, as the kit draws it, and the first breadcrumb is the admin's own "Admin" (it was "Administration" in French). It needs `masilia/ibexa-admin-kit` `^0.2`.

## [0.2.10] - 2026-11-22

### Added
- Labels (English and French, domain `forms`) for the policies of the module `masilia_site` in Admin > Roles: `role.policy.masilia_site` and its functions. Before, the role editor showed the raw keys.

## [0.2.9] - 2026-11-21

### Fixed
- Activating a site no longer fails with "Limitations did not validate" in a project that already has an Anonymous role with a `user/login` list of siteaccesses, which is what a project brought to the registry has (the siteaccesses of its old configuration, or of sites that are still drafts). Ibexa refuses a list with a siteaccess it does not know; the list is now written without such values (they come back when their site is activated).

## [0.2.8] - 2026-11-20

### Fixed
- An **active** site of the registry can be changed again. The validation saw the groups completed by the registry as if the project's YAML declared them, so an active site found its own name, siteaccesses, admin siteaccess and root "still declared by the project" and `update()` (and the Save button of Admin > Sites) was refused with HTTP 400; only a draft or a disabled site could be changed. The validation now reads the YAML alone.
- A change that fails after it was stored (the Anonymous role refuses an update, for instance: "Limitations did not validate") no longer leaves the site half changed: the stored site goes back to what it was and the error says the site was not changed.

## [0.2.7] - 2026-11-20

### Added
- Docs: a *Stay informed* section in the README: how to be told of new releases (GitHub Watch, the releases feed, `composer outdated`, Dependabot) and where to read what changes.

## [0.2.6] - 2026-11-20

### Changed
- The page of the sites is no longer wrapped in the `container ibexa-container` section (0.2.5 added it): it is back to the root of the React application in the content block.

## [0.2.5] - 2026-11-20

### Fixed
- The page of the sites is wrapped in the `container ibexa-container` section that every Ibexa admin list uses, so that it has the margins of the other pages.

## [0.2.4] - 2026-11-19

### Added
- Docs: a *With Symfony Flex* section in the README and in the skill: the Masilia recipes (`MasiliaLabs/recipes`) enable the bundle and write its route and config files on `composer require`.

## [0.2.3] - 2026-11-19

### Fixed
- `doctrine:schema:update --dump-sql` no longer wants to convert the columns of `masilia_site` and `masilia_setting`: they were created with the `ascii` character set, which the mapping does not declare. A migration gives them the character set of their table (utf8mb4); the data is ascii text and does not change. Additive and idempotent.

## [0.2.2] - 2026-11-19

### Fixed
- Install docs: the admin is built with `php bin/console ibexa:encore:compile` (`yarn encore dev --config-name ibexa` does not exist on a blank project); README and skill corrected.

## [0.2.1] - 2026-11-19

### Added
- An agent skill, `skills/masilia-ibexa-sites`, for AI coding agents that work with the package; the README says how to install it.

### Changed
- The Masilia dependencies come from Packagist: the `repositories` entries of `composer.json` are gone.

## [0.2.0] - 2026-11-17

### Added
- A site has a contact email and an address (`masilia_site` migration `Version20261116000000`). The registry answers `site_name`, `site_url`, `site_email` and `site_address` in the `masilia_ibexa_sites` namespace of the configuration resolver, and the admin siteaccess of a site in the `masilia_editorial_toolbox` namespace.
- A validation problem can be a **warning**: a cookie domain that also reaches another site no longer prevents saving.
- The list shows Site, Design, Status, Addresses and Admin, and takes the whole width.

### Fixed
- Services that ask for the siteaccess groups with `#[Autowire]` now get the groups of the registry too (the compiled groups are replaced after autowiring).
- Notifications go through Ibexa's notification helper, and the panel closes before the toast.

### Changed
- Requires `masilia/ibexa-admin-kit` `^0.1.1`, and declares the dependencies the code uses directly.
- Examples and test fixtures are neutral (no project names).

## [0.1.1] - 2026-11-15

### Fixed
- Accepts `doctrine/orm` `^2.20 || ^3.0` (Ibexa 5 runs ORM 2.20).

## [0.1.0] - 2026-11-15

First release.

### Added
- The registry of sites (`masilia_site`, `masilia_setting`), served at run time: host and prefix matcher, siteaccess provider, groups, default siteaccess, session and per-siteaccess settings.
- Draft, active and disabled sites; activating a site lets visitors in through the Anonymous role.
- Field-by-field validation of names, hosts, prefixes, languages, addresses and the cookie domain.
- The admin page `/sites` (React and the Universal Discovery Widget), the JSON API under `/api/masilia/sites`, and the policies `masilia_site/view` and `masilia_site/manage`.
- Commands `masilia:sites:import-static` and `masilia:sites:set-status`.
- The contracts in `Masilia\Contracts\IbexaSites`.

[Unreleased]: https://github.com/MasiliaLabs/ibexa-sites/compare/1.1.0...HEAD
[1.1.0]: https://github.com/MasiliaLabs/ibexa-sites/compare/1.0.0...1.1.0
[1.0.0]: https://github.com/MasiliaLabs/ibexa-sites/compare/0.4.0...1.0.0
[0.4.0]: https://github.com/MasiliaLabs/ibexa-sites/compare/0.3.2...0.4.0
[0.3.2]: https://github.com/MasiliaLabs/ibexa-sites/compare/0.3.1...0.3.2
[0.3.1]: https://github.com/MasiliaLabs/ibexa-sites/compare/0.3.0...0.3.1
[0.3.0]: https://github.com/MasiliaLabs/ibexa-sites/compare/0.2.10...0.3.0
[0.2.10]: https://github.com/MasiliaLabs/ibexa-sites/compare/0.2.9...0.2.10
[0.2.9]: https://github.com/MasiliaLabs/ibexa-sites/compare/0.2.8...0.2.9
[0.2.8]: https://github.com/MasiliaLabs/ibexa-sites/compare/0.2.7...0.2.8
[0.2.7]: https://github.com/MasiliaLabs/ibexa-sites/compare/0.2.6...0.2.7
[0.2.6]: https://github.com/MasiliaLabs/ibexa-sites/compare/0.2.5...0.2.6
[0.2.5]: https://github.com/MasiliaLabs/ibexa-sites/compare/0.2.4...0.2.5
[0.2.4]: https://github.com/MasiliaLabs/ibexa-sites/compare/0.2.3...0.2.4
[0.2.3]: https://github.com/MasiliaLabs/ibexa-sites/compare/0.2.2...0.2.3
[0.2.2]: https://github.com/MasiliaLabs/ibexa-sites/compare/0.2.1...0.2.2
[0.2.1]: https://github.com/MasiliaLabs/ibexa-sites/compare/0.2.0...0.2.1
[0.2.0]: https://github.com/MasiliaLabs/ibexa-sites/compare/0.1.1...0.2.0
[0.1.1]: https://github.com/MasiliaLabs/ibexa-sites/compare/0.1.0...0.1.1
[0.1.0]: https://github.com/MasiliaLabs/ibexa-sites/releases/tag/0.1.0
