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

### Update 1 — Shopware 6.7.17.1 compatibility
Branch: `update/6.7.17.1`. Target: live before Christmas 2026 (D10); needed for the warranty label feature of the newer Shopware version.
Steps: (1) anonymized live data copy incl. media (`setup.md`, D9; tools ready 2026-12-21, live screenshot set `live` taken 2026-12-21); (2) baseline on `main` 6.7.4.0: smoke test, screenshots, snapshot; (3) update on the branch, smoke test, visual comparison, PartStream runtime test; (4) live update per `setup.md`.
- Scope: update core 6.7.4.0 → 6.7.17.1 locally; check and fix custom plugins, child theme templates/overrides and Horizon compatibility; adjust `composer.json` constraints if needed.
- Non-scope: new features, refactoring beyond what compatibility requires.
- Acceptance: local install on 6.7.17.1 passes the smoke test with no PHP/JS errors; changes documented; live update procedure (`setup.md`) executed and smoke-tested on live.
- Affected data: Shopware core migrations only (no custom data changes expected).
- LeadPartstream: static compatibility check passed 2026-12-21, no plugin change needed; runtime test pending (`leadventure-partstream-report.md`).
- Risks: known issues #3/#4 (child theme JS) on theme compile/build; Horizon version may need a vendor update for 6.7.17; PickwareDhl update conflict with SwagPlatformSecurity (#15); meaningful testing needs representative data (live data copy, step 1).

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
- 2026-12-21 — LeadPartstream static compatibility check for 6.7.17.1 (no issue); findings and update notice sent to LeadVenture; live data copy plan (D9) and decision to update before Christmas (D10) documented.
- 2026-12-18 — Foundation: docs, DDEV setup, all live plugins imported and classified; PartStream findings drafted for LeadVenture.
- 2026-12-18 — Initial import of custom plugins and themes from live (Shopware 6.7.4.0).
