# Roadmap

## Active

### Foundation
Goal: reproducible local shop and documented codebase.
- [x] Analysis, `.gitignore`, untrack OS files and PartStream log
- [x] `CLAUDE.md`, docs
- [x] Import live `composer.json`/`composer.lock`, production template files, DDEV setup (D1, D6)
- [x] All plugins from live added and classified (D7); local install with all plugins verified
- [ ] Manual browser smoke test (`setup.md`) — needs representative content (products, CMS pages incl. PartStream catalogue)

## Planned

### Update 1 — Shopware 6.7.17.1 compatibility — **done, live 2026-12-22**
Branch: `update/6.7.17.1`. Target: live before Christmas 2026 (D10); needed for the warranty label feature of the newer Shopware version.
Steps: (1) anonymized live data copy incl. media (`setup.md`, D9; tools ready 2026-12-21, live screenshot set `live` taken 2026-12-21); (2) baseline on `main` 6.7.4.0: smoke test, screenshots, snapshot; (3) update on the branch, smoke test, visual comparison, PartStream runtime test; (4) live update per `setup.md`.
- Scope: update core 6.7.4.0 → 6.7.17.1 locally; check and fix custom plugins, child theme templates/overrides and Horizon compatibility; adjust `composer.json` constraints if needed.
- Non-scope: new features, refactoring beyond what compatibility requires.
- Acceptance: local install on 6.7.17.1 passes the smoke test with no PHP/JS errors; changes documented; live update procedure (`setup.md`) executed and smoke-tested on live.
- Affected data: Shopware core migrations only (no custom data changes expected).
- LeadPartstream: static compatibility check passed 2026-12-21, no plugin change needed; runtime test pending (`leadventure-partstream-report.md`).
- **Status 2026-12-21: local update done and green** (smoke test incl. `--local`, no PHP errors after the update). Look approved (steps 12–14). Open before live: full visual compare + new `local-6.7.17` baseline, sticky header check, PayPal 10.10.1 on live first (#18), PartStream runtime test on live.
- Run log 2026-12-21 (local, live data copy):
  1. Live data copy imported (13,670 products, 76,826 orders, anonymized), 12,422 media files, 12,065 thumbnails generated (`media:generate-thumbnails --strict`, 11.5 min).
  2. Baseline on `main` 6.7.4.0: visual compare against `live` — 16/32 identical; differences explained (PartStream widget does not load off the live domain #22, "Neue Artikel" data/order, PayPal installment banner missing because PayPal is unconfigured on the copy). Screenshot set `local-6.7.4` taken and verified stable. `tools/smoke/smoke.sh --local`: all checks passed. DB snapshot `live-20261221`.
  3. Branch `update/6.7.17.1`: maintenance mode on, `system:update:prepare`, `composer.json` → 6.7.17.1.
  4. `composer update` refused: `swag/paypal` 10.2.0 has 6 security advisories (#18) and `symfony/flex` < 2.10 conflicts with Symfony 7.4. Fix: `SwagPayPal` replaced as a whole package with 10.10.1 (GitHub release = complete package incl. built assets and `checksum.json`), `composer.json` `swag/paypal` 10.10.1, update incl. `swag/paypal symfony/flex`. Result: core/storefront/administration/elasticsearch 6.7.17.1, Symfony 7.4.27, paypal-sdk 1.12.0, 25 installs / 119 updates / 1 removal.
  5. Flex added `TwigComponentBundle` and `McpBundle` to `config/bundles.php` (required) and recipe files `config/packages/mcp.yaml`, `config/routes/mcp.yaml` → deleted (#20).
  6. `cache:clear` → PHP fatal error in PickwareDhl 3.10.2 (#19). Fix: `PickwareDhl` 3.29.2 (Store, constraint `>=6.7.2.0 <6.8`) and `zenitPlatformHorizon` 5.11.2 (`~6.7.0`) replaced as whole packages.
  7. `system:update:finish` failed: `Invalid "base_uri" option: host or scheme is missing in ""` — `.env` `SERVICE_REGISTRY_URL=""` no longer disables the Shopware services in 6.7.17 (#23). `.env` switched to `ENABLE_SERVICES=0`; then `system:update:finish` OK (all 220 core 6.7 migrations applied, 27 s).
  8. `plugin:refresh`; `SwagPlatformSecurity` deactivated (#15); `plugin:update SwagPayPal` (10.2.0 → 10.10.1), `PickwareDhl` (3.10.2 → 3.29.2), `zenitPlatformHorizon` (5.4.2 → 5.11.2); `SwagPlatformSecurity` reactivated; `cache:clear`, `theme:compile` (3 sales channels, 14 s), maintenance off.
  9. Log: errors only from the window between code swap and plugin update (the scheduler ran Pickware tasks before their tables existed). Those tasks stayed `failed` and are never picked up again → rescheduled with `scheduled-task:schedule --force --immediately <task>`; no new errors afterwards. Core task `media.cleanup_corrupted_media` fails daily (#24, harmless).
  10. `tools/smoke/smoke.sh` read-only and `--local`: all checks passed (incl. PartStream `/partsapi` product + cart, quote and order confirmation documents).
  11. Template check: every block the child theme, `PfOrderConfirmation`, `PfQuoteDocument` and `LeadPartstream` override still exists in Horizon 5.11.2 / core 6.7.17.1.
  12. Visual compare against `local-6.7.4`: 16/32 identical. Since 6.7.17 the cookie banner is shown again to visitors without a `cookie-config-hash` cookie (#25; tool now dismisses it). Remaining differences are Horizon 5.5–5.11 design changes, all in header, product cards and product detail page: (a) a "Home" entry in the main navigation (Horizon removed its own switch `zen-main-navigation-home`, the core sales channel setting applies now), (b) cart total hidden while the cart is empty (`zen-shop-navigation-cart-total` default `conditional`), (c) product number/GPSR as small label above the value (`zen-product-details-style` default `small`), (d) logo about 20 % larger, rating next to the stars, full-width buy button, taller product cards (image area), fewer page numbers in the mobile pagination. (a)–(c) can be reverted by configuration (tested locally: home `home_enabled = 0`, cart total `visible`, details style `standard`; these values are currently set in the local DB); (d) are layout changes of the theme. **Decided 2026-12-21 (Marc): new Horizon look accepted; "Home" removed and header compacted (step 13), off-canvas fix (step 14); (b) and (c) stay at the Horizon defaults.**
  13. Header reduced as part of the update (Marc, 2026-12-21; configuration and custom CSS only, no code): "Home" removed (sales channels `home_enabled = 0`); Horizon Set 1 header height 120 → 80, padding bottom 0 → 12, logo size 80 → 100 %, main navigation padding 20 → 16; custom CSS (Horizon plugin config `customCss`, admin-maintained): icons in the top bar moved closer to the navigation (`top: -50px` → `-36px`), logo shift `-30px` → `-14px` (vertically centred), fixed header row height (110 px) removed, new rule below 992 px puts the menu button at the far right after the action icons (Horizon has no option for this; its template orders logo → menu button → icons). Result: desktop header 162 → 134 px, logo and full navigation in one row from 1280 px (checked 1280/1440/1470 with a filled cart), mobile/tablet checked at 390/768/1100 px. Steps for live in the runbook (`setup.md`, step 4).
  14. Child theme fix (code, `zenitPlatformHorizonSet1/.../scss/base.scss`): in the off-canvas menu of a category without subcategories the back link shrank next to the long "… anzeigen" link and "Zurück" broke letter by letter (Horizon 5.11 regression; fine on live 5.4.2). Back link now `flex-shrink: 0; white-space: nowrap`; checked at 390 px.
  15. Final procedure tested end to end (2026-12-21, from snapshot `live-20261221`, code `main` → branch): maintenance on, workers stopped, `theme:change --all Storefront` (Shopware refuses to deactivate an assigned theme), all 16 active plugins deactivated one by one (one call with all names failed), `system:update:prepare`, code + `composer install`, `system:update:finish` (220 migrations), `plugin:refresh`, `plugin:update` SwagPayPal/PickwareDhl/zenitPlatformHorizon while inactive, all 16 activated (Horizon before Set 1), theme back only for the main channel (`-s`; the two "(Nicht verwenden)" channels use Storefront, `--all` would be wrong), header settings + `docs/update-1` custom CSS, compile, maintenance off, workers on. Result: theme config intact (216 values), smoke test read-only and `--local` green, only `media.cleanup_corrupted_media` failed (#24); one-off queue errors on first worker start (`No handler for message`, `Could not decode message`) for messages queued before the update, none afterwards. The SwagPlatformSecurity conflict (#15) does not occur with all plugins deactivated. Runbook in `setup.md` rewritten accordingly (one command per block, DB/file backup). Fresh live screenshot set `live` taken (32/32; morning set kept as `live-20261221-morning`).
- Live 2026-12-22 (admin shows 6.7.17.1): non-admin user Tom Winkler (role "Quad-Teile24") got "Fehlende Berechtigungen: document_file:read" in orders (#27). Role compared against the 6.7.17.1 order role (otherwise complete); `document_file` all four and `document` Löschen added in the admin. Role check added to runbook step 19 and the general update procedure.
- Live 2026-12-22: legal guarantee notice in the checkout active and working with the standard templates (no child theme change); GARAN label not used because the shop offers no commercial guarantee (D11).
- Risks: known issues #3/#4 (child theme JS) on theme compile/build; PickwareDhl update conflict with SwagPlatformSecurity (#15); Horizon 5.11 look changes (step 12); meaningful testing needs representative data (live data copy, step 1).

### PartStream endpoint hardening (known issues #1, #5, #6, #7, #8, #14) — not a blocker for Update 1 (D10) — **on hold: reported to LeadVenture (D8, `leadventure-partstream-report.md`); the spec below is our background proposal, not implemented by us**

**Goal:** prices and products written by `/partsapi` come only from ARI, never from the browser. Customer-visible behaviour stays the same.

**Basis (tested 2026-12-18):** `GET https://partstream.arinet.com/Parts/GetDetails?ariq=<assembly path>&responsive=true&arik=<key>&aril=DE-EU&ariv=<shop URL>` answers without browser headers with JSON `{"html": …}`. Each orderable part contains an add-to-cart button whose `name` is the exact string the widget sends (`arisku=…&ariprice=314.36&aribrand=BRP&…`). Parts without price ("kontaktiere uns") have no button.

**Scope**
1. `/partsapi` takes the assembly path from the `#` fragment of `arireturnurl`, calls `GetDetails` server-side with key, region `DE-EU` and shop URL from config (never from the request), and parses the add-to-cart buttons into SKU → prices.
2. The request is accepted only if `arisku` is in that assembly, `aribrand` matches, and `ariprice` equals ARI's price for that SKU (±0.01). The stored price is ARI's price. Create/update logic as today, including regular products with the same number (now with a verified price).
3. ARI error, timeout (3 s), unparseable answer or mismatch → reject (HTTP 4xx/503), no product change, warning in the Shopware log (without key).
4. Input validation: SKU format/length, brand allowlist (KYG, BRP, BRP_SEA, YAM, YAME), quantity integer 1–99, description length, assembly path format/length; tax/config missing → clean error.
5. Rate limit per IP on `/partsapi` (mechanism to be confirmed against Shopware docs during implementation).
6. Logging via Shopware logger (SKU, old/new price, result) replaces `tasklog.txt`.
7. Catalogue JS (child theme template): build the request with `JSON.stringify`, show a German message on rejection instead of adding an invalid line item; app key read from plugin config instead of hard-coded.
8. Remove dead code: `/partstream` route, `PartspageController`, its template, example storefront plugin, broken admin example module.

**Non-scope:** catalogue UI, cart/checkout, existing PartStream products, manufacturer mapping, caching of ARI answers, other plugins.

**Acceptance criteria** (verified locally with the real key in local plugin config only)
- Genuine add-to-cart from the catalogue creates a new part / updates an existing one and lands in the cart as today.
- Manipulated price, SKU not in assembly, fake assembly path, wrong brand → rejected, product unchanged.
- ARI unreachable or slow → rejected with message, product unchanged, logged.
- Invalid input → 4xx, no PHP error; rate limit triggers.
- No `tasklog.txt` written; no key in logs; `/partstream` gone; admin/storefront builds succeed.
- Security review run; docs updated (architecture, known issues, Betriebshandbuch).

**Affected data:** `product` (create/price update, as today). No schema change, no migration.

**Risks:** `GetDetails` is undocumented and may change → the add-to-cart fails safely (rejected + logged) instead of trusting the browser; ask ARI whether server-side use is permitted. Encoding of the assembly path (`%2C` vs `,`) to be verified with real requests.

## History
- 2026-12-22 — Header strip reduced to the QUADDRIVER link (right); service info (hours, phone) removed, strip hidden on phones. Footer: logo top aligned with the headings (24 px), all heading lines white (Horizon drew the hotline column's in green), QUADDRIVER link first in "Information" with a permanent green underline (Horizon's hover line). Homepage teaser: QUADDRIVER logo is now a link in the text column's top-right corner.
- 2026-12-22 — Header strip swapped: our service info (hours, phone) left above the logo, QUADDRIVER link right and quieter, phones show only hours/phone. Footer: logo 240 px left-aligned with the headings, external-link icon for new-tab footer links. Rollout guide `docs/de/deployment-2026-12-22-checkout-header.md`.
- 2026-12-22 — Header variant A (of three mockups): Horizon marketing text is HTML (`docs/cms/quaddriver-topbar-marketing-text.html`, whole sentence is the link, phone/hours right, no button; no `;` allowed, it splits slides), top bar 34 px in a darker navy, icons back in the main row (old `top: -36px` and logo `-14px` rules removed). Desktop header 134 → 126 px, mobile 142 → 134 px. Homepage teaser now with photo (split layout) and new copy.
- 2026-12-22 — Cross-link to QUADDRIVER (vehicle sales, same owner), label "Fahrzeuge neu & gebraucht", all admin-only, links with UTM `utm_campaign=shop-crosslink`: (1) Horizon top-bar marketing text + button "Zu quaddriver.de" (new tab), custom CSS hides login/register next to it and keeps it on one line on mobile; (4) footer link category in "Information" after "Über Uns" (new tab); (5) homepage teaser as Horizon "Code" element (`docs/cms/quaddriver-home-teaser.html` + `.css`). Mobile header grows by the top bar (100 → 142 px).
- 2026-12-22 — Checkout: header fix in the Horizon custom CSS (`docs/custom-css/`, to be applied on live by hand) and legal guarantee notice moved to the main column (child theme, D12).
- 2026-12-22 — Update 1 live (Shopware 6.7.17.1, PayPal 10.10.1, PickwareDhl 3.29.2, Horizon 5.11.2); branch `update/6.7.17.1` merged into `main`. Local shop re-cloned from the updated live database (anonymized, D9).
- 2026-12-21 — LeadPartstream static compatibility check for 6.7.17.1 (no issue); findings and update notice sent to LeadVenture; live data copy plan (D9) and decision to update before Christmas (D10) documented.
- 2026-12-18 — Foundation: docs, DDEV setup, all live plugins imported and classified; PartStream findings drafted for LeadVenture.
- 2026-12-18 — Initial import of custom plugins and themes from live (Shopware 6.7.4.0).
