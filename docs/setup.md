# Setup, build and deployment

## Local environment
Requirements: Docker and DDEV (decision D6). PHP 8.4, MariaDB 10.11, Composer and Node run inside DDEV; host versions do not matter. Config: `.ddev/config.yaml`. Verified 2026-12-18 on a fresh install.

First start:
```bash
git clone <repo> quad-teile24 && cd quad-teile24
ddev start
ddev composer install          # exact live versions from composer.lock

# local secrets (never committed); DDEV has already written DATABASE_URL, APP_URL, APP_ENV, MAILER_DSN to .env.local
printf 'APP_SECRET=%s\nINSTANCE_ID=%s\n' "$(openssl rand -hex 16)" "$(openssl rand -hex 16)" >> .env.local

ddev exec bin/console system:install --basic-setup --create-database   # admin user: admin / shopware
ddev exec bin/console plugin:refresh
ddev exec bin/console plugin:install --activate --skip-asset-build \
  zenitPlatformHorizon zenitPlatformHorizonSet1 zenitPlatformChildThemeGenerator \
  SwagPlatformSecurity SwagPayPal SwagExtensionStore SwagMigrationAssistant FroshTools \
  IwvPartialDocuments MelomCustomerGroupTax OvrMultiTracker TmmsCmsElementPeriodRequestForm \
  WeloPlatformExportDocumentZip PfOrderConfirmation PfQuoteDocument LeadPartstream

# PickwareDhl conflicts with SwagPlatformSecurity during install (known issue #15)
ddev exec bin/console plugin:deactivate SwagPlatformSecurity
ddev exec bin/console plugin:install --activate --skip-asset-build PickwareDhl
ddev exec bin/console plugin:activate SwagPlatformSecurity

ddev exec bin/console assets:install
ddev exec bin/console theme:refresh
ddev exec bin/console theme:change --all zenitPlatformHorizonSet1
ddev exec bin/console cache:clear
ddev restart                   # restarts the queue/scheduler daemons on the installed shop
```
Shop: https://quad-teile24.ddev.site — Admin: https://quad-teile24.ddev.site/admin — Mail: `ddev mailpit`

Do **not** install the app `SwagAnalytics` locally: it registers the shop with an external Shopware service.

Queue worker and scheduled tasks run as DDEV daemons (same role as the live cron jobs); check with `ddev exec sudo supervisorctl status`.

### Environment parity with live
Non-secret live settings (2026-12-18) are kept in the committed `.env`; secrets (`APP_SECRET`, `INSTANCE_ID`, `DATABASE_URL`, mailer, API keys) only in `.env.local`. Live config overrides in `config/packages/` are limited to `shopware.yaml` (admin worker disabled).

| Variable | Live value | Meaning |
|---|---|---|
| `SHOPWARE_ES_ENABLED` / `SHOPWARE_ES_INDEXING_ENABLED` | `0` | OpenSearch not used; search runs on MariaDB — no search service needed locally |
| `LOCK_DSN` | `flock` | File-based locks |
| `BLUE_GREEN_DEPLOYMENT` | `1` | Shopware default |
| `SERVICE_REGISTRY_URL` | `""` | Shopware service registry disabled |

Configure LeadPartstream (tax, category, stock, delivery time, API key) in the admin before testing PartStream.

Test data: a fresh install has no products or CMS pages. For realistic tests use an anonymized live data copy (next section).

### Live data copy (decision D9)
Tools: `tools/live-copy/` (no data in them). Working folder for dumps: `~/quad-dumps/` (outside the repo, not synced to iCloud/Dropbox); the anonymize script refuses to write inside the repo.

1. **Dump** (credentials stay on the server; `remote-dump.sh` reads `DATABASE_URL` from the live `.env` files):
   ```bash
   mkdir -p ~/quad-dumps && chmod 700 ~/quad-dumps
   ssh <user>@<host> "bash -s -- '<shop-path>'" < tools/live-copy/remote-dump.sh > ~/quad-dumps/live-raw.sql.gz
   ```
   Alternative without the script, with the values from the live `DATABASE_URL` (`mysql://<db-user>:<db-pass>@<db-host>:<port>/<db-name>`); the password is typed blind and sent via stdin, so it is neither in the shell history nor in the server's process list (`mariadb-dump` if `mysqldump` is missing):
   ```bash
   read -rs DBPW && echo "$DBPW" | ssh <user>@<host> 'read -r P; MYSQL_PWD="$P" mysqldump -h <db-host> -P <port> -u <db-user> --single-transaction --quick --hex-blob --no-tablespaces --routines --triggers --default-character-set=utf8mb4 <db-name> | gzip' > ~/quad-dumps/live-raw.sql.gz; unset DBPW
   gunzip -t ~/quad-dumps/live-raw.sql.gz && echo OK
   ```
2. **Anonymize** in a throwaway MariaDB 10.11 container (`anonymize.sh` + `anonymize.sql`; prints counts only, writes no dump if any check is not 0; removes the container incl. its data volume; output file mode 600):
   ```bash
   tools/live-copy/anonymize.sh ~/quad-dumps/live-raw.sql.gz
   rm ~/quad-dumps/live-raw.sql.gz
   ```
   Covered: customers, addresses, order customers/addresses, newsletter recipients, review authors, admin users → fake data (`Max Mustermann`, `…@example.com`); carts, contexts, logs, queue, version history, Pickware shipments, PayPal vault tokens, migration assistant data, form submissions → emptied; `system_config` secrets (PayPal, SMTP, Pickware/DHL, store, app shop id) → removed; order/document deep link codes and sales channel/product export access keys → regenerated (they are valid on live); apps, webhooks, analytics → deactivated; sales channel domains → `https://quad-teile24.ddev.site`. The checks also scan every column named like an e-mail, name, street, city, zip or phone in all tables, so newly added plugin tables show up. Column list derived from the local schema (2026-12-21); tested against a local dump incl. a negative test.
   Login afterwards: admin `admin` / `shopware`; every customer account has the password `shopware`.
3. **Import:**
   ```bash
   grep -q "^APP_SECRET=" .env.local || echo "APP_SECRET/INSTANCE_ID missing: run the printf line from First start"   # DDEV may rewrite .env.local and drop them; console then fails with "Key cannot be empty"
   touch install.lock             # otherwise the storefront shows the installer
   ddev import-db --file=~/quad-dumps/quad-clean-<date>.sql.gz
   ddev exec bin/console system:update:finish   # only if the dump is newer than the checked-out code
   ddev exec bin/console plugin:refresh
   ddev exec bin/console cache:clear
   ddev exec bin/console theme:compile
   ```
4. **Media:** only `public/media` (original files); target `public/media/` in the repo (gitignored, bind-mounted via `upload_dirs`). A tar stream is much faster than rsync for many folders. Never copy `files/` (documents, invoices).
   ```bash
   ssh <user>@<host> "du -sh '<shop-path>/public/media'"
   ssh <user>@<host> "tar -C '<shop-path>/public' -cf - media" | tar -C public -xf -
   ddev exec bin/console media:generate-thumbnails     # thumbnails are rebuilt locally
   ```
5. `ddev exec bin/console theme:compile`, `ddev restart`, smoke test; then `ddev snapshot --name live-<date>` as the local baseline.

### Smoke test script
`tools/smoke/smoke.sh [BASE_URL] [--local]` automates the checklist below: pages, GPSR, search/suggest, cart incl. delivery time. `--local` (DDEV only) adds `/partsapi` + cart and admin document creation (`quote`, `order_confirmation`); it writes data, so run it after taking snapshots/screenshots or restore the snapshot afterwards.

### Visual comparison
Tool: `tools/visual/` (Playwright, runs on the host; pages in `pages.js`, desktop 1440 px + mobile Pixel 7, full page). Screenshots and reports are gitignored.
```bash
cd tools/visual && npm ci && npm run setup                              # once
SET=live BASE_URL=https://www.quad-teile24.de npm run baseline          # write baseline set "live"
SET=live BASE_URL=https://quad-teile24.ddev.site npm run compare        # compare local shop against it
npm run report                                                          # HTML report with diff view
```
Use one `SET` per reference state (e.g. `live`, `local-6.7.4`). Cookie banner, sticky header and scroll-up button are neutralized and sliders frozen on their first slide (`screenshot.css`, `visual.spec.js`); JS console errors are listed as annotations in the report. Pages with live data (prices, stock, "Neue Artikel") differ legitimately between live and a copy from another day: judge the diffs in the report, a failed comparison alone is not a defect.

## Build
- Theme/SCSS changes: `bin/console theme:compile`
- Storefront JS changes: `bin/build-storefront.sh` — **caution:** see known issue #3 (child theme JS has no source yet).
- Administration JS changes: `bin/build-administration.sh`

## Smoke test checklist
1. Home, category, product detail page render without JS console errors.
2. Header search modal: parts search and classic search tiles work.
3. Product detail shows GPSR info for a manufacturer with `custom_gpsr_` set.
4. Cart shows delivery time per line item.
5. PartStream catalogue loads; "add to cart" adds the part to the cart.
6. Admin → order → create "Angebot" and "Auftragsbestätigung" documents; numbers increment.

## Update 1 runbook: 6.7.4.0 → 6.7.17.1 (live)
Tested end to end on the local live copy on 2026-12-21 in exactly this order (roadmap "Update 1", run log steps 1–15). Horizon look approved (steps 12–14). Packages: `SwagPayPal` 10.10.1, `PickwareDhl` 3.29.2, `zenitPlatformHorizon` 5.11.2 (same files as `custom/plugins/` on branch `update/6.7.17.1`). Every command runs via SSH **in the shop directory** (where `bin/console` is); each block is one command.

Zenit child theme note ([themedocs: child theme update](https://themedocs.zenit.design/tutorials/child-theme-update)): "Horizon Set 1" (4.3.0, `configInheritance`) needs no Zenit child theme update. **Never upload a Set 1 ZIP via the admin**: it replaces the whole folder and deletes our customizations. Our child theme changes are deployed by SFTP (step 17).

### Before (done 2026-12-21)
- Live screenshots: set `live` taken right before the update (`tools/visual`, 32/32).
- Maintenance mode on with the office IP whitelisted (admin, per sales channel). With the whitelist, the shop can be checked before it is opened again.

### 1. Pause the cron jobs
In the hosting panel, pause the cron jobs for `scheduled-task:run` and `messenger:consume` until step 20. Otherwise new plugin code runs tasks before its migrations, and those tasks stay `failed`.

### 2. Backups
Backup directory outside the web root:
```bash
mkdir -p ~/backups && chmod 700 ~/backups
```
Database. Values from `DATABASE_URL` in `.env.local` (`mysql://<db-user>:<db-pass>@<db-host>:<port>/<db-name>`). Type the password blind, so it stays out of the shell history and the process list:
```bash
read -rs DBPW
```
```bash
MYSQL_PWD="$DBPW" mysqldump -h <db-host> -P <port> -u <db-user> --single-transaction --quick --hex-blob --no-tablespaces --routines --triggers --default-character-set=utf8mb4 <db-name> | gzip > ~/backups/db-before-update1-$(date +%F-%H%M).sql.gz
```
```bash
unset DBPW
```
Check the dump (prints OK, size should be several hundred MB):
```bash
gunzip -t ~/backups/db-before-update1-*.sql.gz && echo OK && ls -lh ~/backups/
```
Files (contains `.env.local` with secrets, so it stays in `~/backups`):
```bash
tar -czf ~/backups/files-before-update1-$(date +%F-%H%M).tar.gz composer.json composer.lock symfony.lock .env .env.local config custom/plugins
```
If `mysqldump` is missing, use `mariadb-dump` with the same options.

### 3. Switch the storefront to the standard theme
Shopware refuses to deactivate a theme plugin that is assigned to a sales channel. Expected before: only "Quad-Teile 24 Quad und ATV Ersatzteile und Zubehör" (`01932faaa67c7004ad48f8d038fae5cf`) uses "Horizon Set 1", the two "(Nicht verwenden)" channels use "Storefront", "Headless" has no theme. Check in the admin (Sales channel → Theme) and note any difference.
```bash
bin/console theme:change --all Storefront --no-compile
```

### 4. Deactivate all active plugins
One at a time; a single call with all names failed in the test. Child theme first, then Horizon. `SwagMigrationAssistant` is already inactive and stays so.
```bash
bin/console plugin:deactivate zenitPlatformHorizonSet1
```
```bash
bin/console plugin:deactivate zenitPlatformChildThemeGenerator
```
```bash
bin/console plugin:deactivate zenitPlatformHorizon
```
```bash
bin/console plugin:deactivate FroshTools
```
```bash
bin/console plugin:deactivate IwvPartialDocuments
```
```bash
bin/console plugin:deactivate LeadPartstream
```
```bash
bin/console plugin:deactivate MelomCustomerGroupTax
```
```bash
bin/console plugin:deactivate OvrMultiTracker
```
```bash
bin/console plugin:deactivate PfOrderConfirmation
```
```bash
bin/console plugin:deactivate PfQuoteDocument
```
```bash
bin/console plugin:deactivate PickwareDhl
```
```bash
bin/console plugin:deactivate SwagExtensionStore
```
```bash
bin/console plugin:deactivate SwagPayPal
```
```bash
bin/console plugin:deactivate SwagPlatformSecurity
```
```bash
bin/console plugin:deactivate TmmsCmsElementPeriodRequestForm
```
```bash
bin/console plugin:deactivate WeloPlatformExportDocumentZip
```
Check, should list `0 active`:
```bash
bin/console plugin:list | tail -2
```

### 5. Services switch (#23)
In `.env.local` (or `.env`, wherever it is set), replace `SERVICE_REGISTRY_URL=""` with `ENABLE_SERVICES=0`. Show the current lines:
```bash
grep -n "SERVICE_REGISTRY_URL\|ENABLE_SERVICES" .env .env.local
```
Edit with the hosting editor or `nano .env.local`.

### 6. Prepare the update
```bash
bin/console system:update:prepare
```

### 7. Replace the three plugin packages
Move the old folders to the backup directory:
```bash
mkdir -p ~/backups/plugins-before-update1
```
```bash
mv custom/plugins/SwagPayPal custom/plugins/PickwareDhl custom/plugins/zenitPlatformHorizon ~/backups/plugins-before-update1/
```
Upload the three new folders `SwagPayPal`, `PickwareDhl` and `zenitPlatformHorizon` by SFTP to `custom/plugins/`. Source: branch `update/6.7.17.1`, or the zips in `~/quad-dumps`. PickwareDhl must include its `vendor/` directory. Check the versions:
```bash
grep -h '"version"' custom/plugins/SwagPayPal/composer.json custom/plugins/PickwareDhl/composer.json custom/plugins/zenitPlatformHorizon/composer.json
```
Expected: 10.10.1, 3.29.2, 5.11.2.

### 8. Composer
Set the versions in `composer.json` without installing yet:
```bash
composer require --no-update "shopware/administration:6.7.17.1" "shopware/core:6.7.17.1" "shopware/elasticsearch:6.7.17.1" "shopware/storefront:6.7.17.1" "swag/paypal:10.10.1"
```
```bash
composer update shopware/administration shopware/core shopware/elasticsearch shopware/storefront swag/paypal symfony/flex --with-all-dependencies --no-scripts
```
Expected: about 25 installs, 119 updates, 1 removal, no errors. If `composer` is not found, use `php composer.phar`.

### 9. Remove the Flex recipe leftovers (#20)
Keep the new `config/bundles.php` entries:
```bash
rm config/packages/mcp.yaml config/routes/mcp.yaml && rmdir config/routes
```
```bash
grep -n "TwigComponentBundle\|McpBundle" config/bundles.php
```
Expected: 2 lines.

### 10. Core update
Migrations, about 30 s locally:
```bash
bin/console system:update:finish
```

### 11. Refresh the plugin list
```bash
bin/console plugin:refresh
```
Expected: 17 plugins, 0 active, 3 upgradeable.

### 12. Plugin updates
Run them while the plugins are still deactivated:
```bash
bin/console plugin:update SwagPayPal
```
```bash
bin/console plugin:update PickwareDhl
```
```bash
bin/console plugin:update zenitPlatformHorizon
```
The Horizon update logs a warning about `theme:migrate-translations`. Ignore it and do not run that command (#26).

### 13. Activate the plugins again
Horizon first, then the child theme:
```bash
bin/console plugin:activate zenitPlatformHorizon
```
```bash
bin/console plugin:activate zenitPlatformHorizonSet1
```
```bash
bin/console plugin:activate zenitPlatformChildThemeGenerator
```
```bash
bin/console plugin:activate FroshTools
```
```bash
bin/console plugin:activate IwvPartialDocuments
```
```bash
bin/console plugin:activate LeadPartstream
```
```bash
bin/console plugin:activate MelomCustomerGroupTax
```
```bash
bin/console plugin:activate OvrMultiTracker
```
```bash
bin/console plugin:activate PfOrderConfirmation
```
```bash
bin/console plugin:activate PfQuoteDocument
```
```bash
bin/console plugin:activate PickwareDhl
```
```bash
bin/console plugin:activate SwagExtensionStore
```
```bash
bin/console plugin:activate SwagPayPal
```
```bash
bin/console plugin:activate SwagPlatformSecurity
```
```bash
bin/console plugin:activate TmmsCmsElementPeriodRequestForm
```
```bash
bin/console plugin:activate WeloPlatformExportDocumentZip
```
Check, should list `16 active`:
```bash
bin/console plugin:list | tail -2
```

### 14. Theme back for the main sales channel only
Do not use `--all`: the other channels use "Storefront".
```bash
bin/console theme:change -s 01932faaa67c7004ad48f8d038fae5cf zenitPlatformHorizonSet1 --no-compile
```
If step 3 showed a different assignment, restore that one instead (`-s <sales-channel-id>` per channel).

### 15. Compact header (admin, roadmap step 13)
- Every sales channel → "Startseite konfigurieren": do not show "Home" in the main navigation.
- Content → Themes → Horizon Set 1:
  - header height (desktop) 120 → 80
  - header padding bottom 0 → 12
  - logo size 80 → 100 %
  - main navigation padding 20 → 16
- Extensions → Horizon → configuration → Custom CSS:
  1. Save the live content as a backup file.
  2. Compare it with `docs/update-1/horizon-custom-css.before.css` (state of the live copy, 2026-12-21).
  3. If identical, replace the whole field with `docs/update-1/horizon-custom-css.after.css`. Otherwise apply `docs/update-1/horizon-custom-css.diff` by hand:
     - icons in the top bar: `top: -50px` → `-36px`
     - desktop logo: `margin-top: -30px` → `-14px`
     - delete the fixed header row height (110 px)
     - append the mobile menu button block

### 16. Theme check
The theme configuration of "Horizon Set 1" survives the deactivation (local test: 216 values before and after). Spot-check colours and logo in Themes → Horizon Set 1.

### 17. Upload the child theme (off-canvas fix, roadmap step 14)
Upload `custom/plugins/zenitPlatformHorizonSet1/src/Resources/app/storefront/src/scss/base.scss` from the branch by SFTP (back up the live file first). Only this file changed in the child theme.

### 18. Compile and clear the cache
```bash
bin/console theme:compile
```
```bash
bin/console cache:clear
```

### 19. Check (maintenance still on, office IP whitelisted)
- `tools/smoke/smoke.sh https://www.quad-teile24.de` from the local repo (read-only + cart; never `--local` on live).
- `SET=live BASE_URL=https://www.quad-teile24.de npm run compare` in `tools/visual`, then review `npm run report`. Expected differences: header, product cards, product detail page (Horizon 5.11). Anything else is a finding.
- Manually:
  - PartStream catalogue: add one part to the cart (#22)
  - mobile menu (incl. "Zurück" in a category without subcategories)
  - sticky header while scrolling
- Admin:
  - create "Angebot" and "Auftragsbestätigung" for a test order
  - no Shopware services installed (#23)
  - Extensions list without pending updates
  - role "Quad-Teile24" (and any other non-admin role): `document_file` all four and `document` Löschen under "Detaillierte Berechtigungen" (#27); then a non-admin user opens a document in an order
- Logs:
```bash
ls -t var/log/ | head -3
```
```bash
grep -E "\.(CRITICAL|ERROR)" var/log/prod-$(date +%F).log | tail -20
```

### 20. Open the shop again
Maintenance mode off (admin, or `bin/console sales-channel:maintenance:disable --all`). Then resume the cron jobs. Expect the cookie banner once more for every visitor (#25).

After the first worker runs, look for stuck tasks. `media.cleanup_corrupted_media` may show as failed; that is harmless (#24):
```bash
bin/console scheduled-task:list | grep failed
```
Reschedule each other failed task:
```bash
bin/console scheduled-task:schedule --force --immediately <task-name>
```
Expected once (seen in the local test): `messenger.CRITICAL ... No handler for message` / `Could not decode message` for messages that were queued before the update. They are dropped after 3 retries. Only repeated errors matter.

### Rollback
1. Maintenance on.
2. Move the folders in `~/backups/plugins-before-update1/` back to `custom/plugins/`.
3. Unpack `files-before-update1-*.tar.gz` in the shop directory.
4. Run `composer install --no-scripts`.
5. Restore the database dump: `gunzip -c ~/backups/db-before-update1-<time>.sql.gz | MYSQL_PWD="$DBPW" mysql -h <db-host> -P <port> -u <db-user> <db-name>`, after `read -rs DBPW`.
6. Run `cache:clear` and `theme:compile`, then maintenance off.

A database restore is required once step 10 has run.

## Deployment (custom plugins)
Manual, per plugin:
1. Bump `version` in the plugin's `composer.json` if migrations or update logic changed.
2. Back up the live plugin directory.
3. Upload `custom/plugins/<Plugin>/` via SFTP (exclude `vendor/`, `node_modules/`, logs).
4. On live via SSH: `bin/console plugin:refresh && bin/console plugin:update <Plugin>` (if version changed), `bin/console cache:clear`, and `bin/console theme:compile` for theme changes.
5. Run the smoke test on live.

## Shopware / vendor updates
1. Work on a branch `update/<version>`.
2. Reproduce the update locally on a fresh live data copy (see above):
   - on `main` (live version): smoke test; visual comparison against the `live` set, then `npm run baseline` with `SET=local-<version>`; `ddev snapshot`
   - on the update branch: update composer constraints, `bin/console system:update:finish`, fix plugin incompatibilities, repeat the smoke test, `npm run compare` with `SET=local-<version>`
3. Back up live database and files.
4. Update live via SSH (composer) or the update panel; deploy changed custom plugins; clear cache, compile theme. PickwareDhl updates need `SwagPlatformSecurity` deactivated for the duration (known issue #15).
5. Smoke test on live, then merge the branch into `main`.
6. Check the non-admin roles: new core entities often come without permissions for existing roles (#27). Log in with a non-admin user (or check the role's "Detaillierte Berechtigungen") and go through orders, documents, products and customers; list the roles with `SELECT u.username, u.admin, r.name, r.privileges FROM user u LEFT JOIN acl_user_role ur ON ur.user_id = u.id LEFT JOIN acl_role r ON r.id = ur.acl_role_id;`.
