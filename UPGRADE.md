# Upgrade guide

What to change in your project when you move to a version that breaks something. The full list of changes is in the [CHANGELOG](CHANGELOG.md).

## From 0.4 to 1.0

- Update the packages that read the sites together: `composer update masilia/ibexa-sites masilia/ibexa-blocks masilia/editorial-toolbox masilia/ibexa-admin-kit`. `masilia/ibexa-sites` 1.0 requires the kit `^1.0` and refuses (`conflict`) `masilia/ibexa-blocks` older than 0.13 and `masilia/editorial-toolbox` older than 1.0.
- **What changed for them.** Until 0.4 the registry answered two settings that belong to other packages: `masilia_ibexa_blocks.layout_remote_id` and `masilia_editorial_toolbox.admin_siteaccess`. It no longer does: `ibexa-blocks` 0.13 and `editorial-toolbox` 1.0 ask `CurrentSite` for the site of the request and read the layout and the admin siteaccess from it. Nothing changes for the project: the layout and the admin siteaccess of a site are the ones its record gives. If your own code read these two settings from the configuration resolver for a site of the registry, read `CurrentSite::site()?->layoutRemoteId` and `CurrentSite::site()?->adminSiteaccesses[0]?->name` instead.
- The admin scripts import the kit from its entry points (`@masilia-admin-kit`, `/lib`). A project that built its own pages on the kit follows [the guide of the kit](https://github.com/MasiliaLabs/ibexa-admin-kit/blob/main/UPGRADE.md).
- Rebuild the admin after updating (`php bin/console ibexa:encore:compile`) and hard-reload the page.

## From 0.2 to 0.3

- Requires `masilia/ibexa-admin-kit` `^0.2` (it was `^0.1`). Update the two together: `composer update masilia/ibexa-sites masilia/ibexa-admin-kit`. A project that requires the kit itself has to raise its constraint.
- Rebuild the admin after updating (`php bin/console ibexa:encore:compile`) and hard-reload the page: the admin scripts of the page changed.
- The entry of the **Admin** menu is **Sites manager** (it was "Sites") and so is the title of the page. Nothing to change unless a document or a test of yours names the old label.
