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
   ddev import-db --file=~/quad-dumps/quad-clean-<date>.sql.gz
   ddev exec bin/console plugin:refresh
   ddev exec bin/console cache:clear
   ```
4. **Media:** only `public/media` (original files); target `public/media/` in the repo (gitignored, bind-mounted via `upload_dirs`). A tar stream is much faster than rsync for many folders. Never copy `files/` (documents, invoices).
   ```bash
   ssh <user>@<host> "du -sh '<shop-path>/public/media'"
   ssh <user>@<host> "tar -C '<shop-path>/public' -cf - media" | tar -C public -xf -
   ddev exec bin/console media:generate-thumbnails     # thumbnails are rebuilt locally
   ```
5. `ddev exec bin/console theme:compile`, `ddev restart`, smoke test; then `ddev snapshot --name live-<date>` as the local baseline.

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
