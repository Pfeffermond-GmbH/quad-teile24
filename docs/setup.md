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

Test data: a fresh install has no products or CMS pages. If a live database dump is used, it must be anonymized (customers, orders, addresses) before it leaves the server and must never be committed.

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
2. Reproduce the update locally (same composer constraints), fix plugin incompatibilities, run the smoke test.
3. Back up live database and files.
4. Update live via SSH (composer) or the update panel; deploy changed custom plugins; clear cache, compile theme. PickwareDhl updates need `SwagPlatformSecurity` deactivated for the duration (known issue #15).
5. Smoke test on live, then merge the branch into `main`.
