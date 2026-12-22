# Decision log

Append-only. Never edit past entries; supersede them with a new entry that references the old one.

## D1 — 2026-12-18 — Repository is a `shopware/production` project
**Decision:** The repo root is a Shopware production-template project pinned by the live `composer.json`/`composer.lock`. Tracked: composer files, `.env` defaults, local Docker setup, config overrides, `custom/plugins`, docs. Ignored: `vendor/`, `var/`, generated `public/` content, `files/`, media, secrets.
**Rationale:** Only a lock file reproduces the exact live version locally; a plugins-only repo drifts. Updates must be testable locally before they run on live.
**Alternative rejected:** plugins-only repo with a README describing `create-project` (no version pinning).

## D2 — 2026-12-18 — Horizon Set 1 is the child theme
**Decision:** `zenitPlatformHorizonSet1` is treated as project-owned code and the only place for theme customizations. Vendor releases of Set 1 are never installed over it; relevant vendor changes are merged manually. `zenitPlatformHorizon` stays unmodified vendor code.
**Rationale:** Existing customizations already live there; moving them to a new plugin is avoidable churn.
**Trade-off:** Set 1 vendor updates require a manual diff/merge.

## D3 — 2026-12-18 — Vendor theme plugins are committed
**Decision:** Horizon and Set 1 are kept in `custom/plugins` in Git.
**Rationale:** Matches live, works without Shopware Store credentials. May be revisited (install via Shopware composer registry) — new entry required.

## D4 — 2026-12-18 — Branch per update, manual deployment
**Decision:** `main` reflects live. Each update or change gets its own branch (e.g. `update/6.7.17.1`), merged after live deployment. Custom plugins are deployed manually via SFTP; Shopware/vendor updates run on live via SSH or update panel after a local test.
**Rationale:** Matches the existing process; no CI/CD infrastructure needed for a single shop.

## D5 — 2026-12-18 — No AI attribution in commits
**Decision:** Commits and PRs contain no AI co-author lines or AI attribution.

## D6 — 2026-12-18 — DDEV for local development
**Decision:** Local environment is DDEV (`.ddev/config.yaml`, project type `shopware6`, PHP 8.4, MariaDB 10.11). The Flex-generated `compose.yaml` from live is not used locally.
**Rationale:** One small config file reproduces the live PHP and MariaDB versions exactly; no Makefile or custom compose file to maintain.
**Alternative rejected:** Shopware `docker-dev` setup (more files, database version must be pinned manually).

## D7 — 2026-12-18 — Three plugin types: custom, third-party, shopware
**Decision:** Every plugin in `custom/plugins/` (and app in `custom/apps/`) is classified as custom (ours, incl. child theme), third-party (other vendors, paid or free) or shopware (first-party `Swag*`). Third-party and shopware plugins are committed unchanged with their exact live version and never edited; fixes go into custom plugins. The classification lives in the inventory in `docs/architecture.md`; rules per type in `CLAUDE.md`. Extends D3 from vendor themes to all third-party and shopware plugins.
**Rationale:** The local shop must match live, and changes must never be lost on a vendor update. Shopware loads plugins only from direct subdirectories of `custom/plugins/`, so types cannot be separated by folder.
**Consequence:** Paid third-party plugins are proprietary and licensed per shop; the repository must remain private.

## D8 — 2026-12-18 — LeadPartstream is maintained by LeadVenture
**Decision:** The PartStream integration (`LeadPartstream`, plus the PartStream catalogue template in the child theme) was built by LeadVenture and stays their responsibility. We do not change it without their agreement; findings (e.g. known issue #1) and proposals (roadmap) are reported to them.
**Rationale:** Clear ownership; avoids diverging versions when LeadVenture extends the plugin (e.g. new manufacturers).

## D9 — 2026-12-21 — Local live data copy, anonymized outside the repo
**Decision:** For update tests the local shop uses a copy of the live database and media. The raw dump is fetched via SSH and anonymized on the developer machine in a temporary MariaDB container, outside the repository and outside DDEV; secrets are replaced in the same step. Only the anonymized dump is imported into DDEV. Dumps, scripts with data and media never go into Git. Supersedes the rule in `setup.md` that a dump must be anonymized before it leaves the server.
**Rationale:** Update tests and before/after visual comparison (theme, CMS, PartStream catalogue) need real content; running anonymization tools on live is avoided. Anonymizing in an isolated container keeps the DDEV queue/scheduler daemons from acting on live configuration.
**Conditions:** raw dump only in a local, non-synced folder (e.g. `~/quad-dumps/`, not Desktop/Documents/iCloud), disk encryption on, raw dump deleted right after anonymization; processing on behalf of the shop owner must be covered by the data processing agreement.
**Alternative rejected:** anonymizing on the live server (`gdpr-dump`) — cleaner, but needs extra tools on live.

## D10 — 2026-12-21 — Update 1 does not wait for the LeadVenture fix
**Decision:** Shopware Update 1 (6.7.17.1) goes ahead before Christmas 2026 without waiting for LeadVenture to fix known issue #1. LeadVenture is informed (`leadventure-partstream-report.md`) that no plugin change or compatibility analysis is needed from them.
**Rationale:** The update is needed for the warranty label feature of the newer Shopware version. Issue #1 exists on 6.7.4.0 as well and is not affected by the update; LeadVenture announced about a month of lead time. Static check (2026-12-21) found no incompatibility of `LeadPartstream` with 6.7.17.1.
**Consequence:** Issue #1 stays open on live until LeadVenture ships a fix; the PartStream runtime test is part of the Update 1 local test.

## D11 — 2026-12-22 — Legal guarantee notice only, no GARAN label
**Decision:** The shop offers only the statutory warranty (Gewährleistung), no commercial guarantee (Garantie). Of the 6.7.17 guarantee features only the harmonised legal guarantee notice in the checkout is used (`core.cart.showLegalGuaranteeNotice`, active on live and checked 2026-12-22). The GARAN label for commercial guarantees (product fields "guarantee confirmed", guarantee months; shown on the product page and per cart line item) stays unused: products keep "guarantee confirmed" off.
**Rationale:** The GARAN label is only for commercial guarantees; showing it without one would be misleading. The notice works with the standard templates: no theme, child theme or plugin overrides its blocks (code check of 6.7.17.1 with Horizon 5.11.2, child theme and all plugins), so no child theme change is needed.
**Consequence:** If a commercial guarantee is offered later, the GARAN label needs per product: guarantee confirmed, guarantee months, manufacturer name and manufacturer number (products created by PartStream via `/partsapi` have no manufacturer number). The cart/line item templates are not overridden either, so it should work without theme changes; check the look in the browser.

## D12 — 2026-12-22 — Inline legal guarantee notice in the main checkout column
**Decision:** The full legal guarantee notice stays inline on the confirm page (`core.cart.showLegalGuaranteeNoticeInline` on, as on live), but the child theme moves it from the aside (below the AGB checkbox) to the main column after the product list (`zenitPlatformHorizonSet1/.../page/checkout/confirm/index.html.twig`). The link "Ihre gesetzlichen Gewährleistungsrechte" in the aside jumps to it.
**Rationale:** In the aside the ~800 px high notice pushed the "Zahlungspflichtig bestellen" button out of view on desktop. Placing it below the button was rejected (the notice must be given before the order is placed); switching to link + modal was considered (no code) but the owner prefers the notice visible on the page.
**Consequence:** Supersedes "no child theme change is needed" in D11 for the placement. On mobile/tablet (stacked layout) the notice still comes before the order button. Check the blocks `page_checkout_confirm_legal_guarantee_notice_inline(_bottom)` and `page_checkout_confirm_hidden_line_items_information` on Shopware updates.
