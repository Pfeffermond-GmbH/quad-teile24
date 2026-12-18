# Known issues

Ranked by severity. Status: **verified** (confirmed in code) or **unverified** (needs a runtime/server check). Remove entries when fixed and note the fix in `roadmap.md` History.

| # | Severity | Issue | Status |
|---|---|---|---|
| 1 | Critical | `POST /partsapi` (`LeadPartstream/src/Storefront/Controller/PartsapiController.php`) is unauthenticated and trusts the client-supplied gross price (the plugin's `apikey` is only the public ARI script key used in the template; the controller never checks it). Any caller can overwrite the price of any existing product matched by product number, and create unlimited visible products with arbitrary name and price. | **verified locally 2026-12-18** (anonymous `curl` set a product from 249.90 € to 0.01 €) |
| 2 | High | Child theme is the vendor plugin `zenitPlatformHorizonSet1`; a vendor Set 1 release would overwrite all customizations (accepted, see decision D2). | verified |
| 3 | High | Child theme JS is hand-written in `dist/`; `src/main.js` is empty. A storefront build likely overwrites it with an empty bundle. | code verified; build effect unverified |
| 4 | Medium | That JS depends on global `jQuery` (`})(jQuery);`), which Shopware 6.5+ and Horizon do not ship. Live works because jQuery 3.7.1 is present on the catalogue page (ARI's JSONP callback is named `jQuery371…`), most likely loaded by the ARI script — an undocumented dependency that an ARI change can break silently, and the search-tile code fails on pages without the ARI script. | dependency verified; source very likely ARI (2026-12-18) |
| 5 | Medium | `PartsapiController::logg()` appends to `tasklog.txt` inside the plugin source directory: unbounded growth (~11,400 inserts since 03/2025), requires writable code directory. File is untracked since 2026-12-18 but still written on live. | verified |
| 6 | Medium | PartStream page + JS duplicated in plugin (`partstream.html.twig`) and child theme (`ari-partstream-catalogue.html.twig`); the theme hard-codes the ARI app key instead of using plugin config. | verified |
| 7 | Medium | LeadPartstream contains skeleton leftovers: admin `main.js` imports non-existent `swag-example` pages (admin build likely fails), storefront `ExamplePlugin` with `alert()`, empty lifecycle methods. | files verified; build failure unverified |
| 8 | Medium | `/partsapi` lacks input validation (non-numeric price, missing `ariqty`, null tax rate → error); request JSON built by string concatenation breaks on quotes; manufacturer IDs hard-coded. | verified |
| 9 | Low | `PfQuoteDocument` and `PfOrderConfirmation` are near-duplicates; `PfQuoteDocument/src/Subscriber/MySubscriber.php` is unregistered dead code; no uninstall cleanup, reinstall may fail on duplicate `document_type.technical_name`. | duplication verified; reinstall unverified |
| 10 | Low | `buy-widget.html.twig` outputs manufacturer custom field `custom_gpsr_` with `|raw` (admin-controlled). `base.scss` `woff` fallback references the `.woff2` file. | verified |
| 11 | Low | Set 1 still ships vendor demo logos in `dist/assets/logo`. | verified |
| 12 | Info | Live system check shows "Open Queues: unknown". Admin worker is disabled and queues run via cron, which likely explains it. Check the cron jobs exist and run on live. | config verified; cause and cron unverified |
| 13 | Info | Unknown whether `zenitPlatformHorizon` was modified after purchase; compare against the original 5.4.2 package. | unverified |
| 14 | Medium | Plugin route `GET /partstream` returns HTTP 500 on 6.7: `services.xml` calls `setTwig()`, removed from `StorefrontController` in 6.7. Unused because the catalogue runs via the child theme CMS template; dead code. | verified locally |
| 15 | High (for updates) | `PickwareDhl` install/update crashes (`ReflectionException ... FileSaverDecorator::$filesystemPrivate`) while `SwagPlatformSecurity` is active, because Pickware reflects on the core `FileSaver` that the security plugin decorates. Workaround: deactivate `SwagPlatformSecurity`, install/update `PickwareDhl`, reactivate. Affects every PickwareDhl update on live. | verified locally |
| 16 | Info | Composer warns that the live `composer.lock` is not up to date with `composer.json` (content hash mismatch). Works, but `composer update` on live may pull unexpected changes. | verified locally; cause unverified |
| 17 | Info | `SwagMigrationAssistant` is installed; if the migration from the old shop is finished, it can be removed (it may store old-shop connection data in the database). | unverified |
