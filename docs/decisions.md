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
