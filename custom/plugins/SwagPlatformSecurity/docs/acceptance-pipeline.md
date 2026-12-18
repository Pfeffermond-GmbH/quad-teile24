# Acceptance pipeline

The Acceptance pipeline runs the Shopware platform and Commercial acceptance test suites (ATS) against released Shopware versions with SwagPlatformSecurity installed and active. It catches cases where the plugin breaks normal shop behaviour.

- Entry point: [`.github/workflows/acceptance-pipeline.yml`](../.github/workflows/acceptance-pipeline.yml). Its header explains the modes and which legs each one runs.
- One test leg: [`.github/workflows/acceptance-run.yml`](../.github/workflows/acceptance-run.yml).
- Release process (what to run for a security release, sign-off): the QOps *Release QA Coordinator guide* and the *Security Release template* on Confluence.

## When it runs

| Trigger | Mode | What it checks |
|---|---|---|
| Pull request to `trunk` that changes `src/`, `composer.json`, the two workflows or `tests/acceptance-compat/` | `smoke` | The PR's plugin code on the latest 6.7, platform only |
| Nightly, 02:00 UTC | `canary` | Latest 6.6 and 6.7, platform and Commercial. Always posts to Slack |
| Push of a `v3.*` or `v4.*` tag | `tag` | The new plugin release on its own minor |
| Manual run | `smoke`, `canary`, `full`, `probe65` or `custom` | `full` is the release run (about 26 legs, about 70 minutes). `custom` runs one chosen cell, e.g. to retry a single failed leg |

Manual runs post to Slack only when `notify` is ticked.

## Reading a red run

First check whether any test ran at all. Many red runs fail during setup.

| Symptom in the log | Cause | What to do |
|---|---|---|
| `FATAL ERROR: Reached heap limit … JavaScript heap out of memory`, exit code 134, during "Build JS Admin" | The Administration build needs about 2 GB of memory | Rerun the failed job. `NODE_OPTIONS=--max-old-space-size=4096` on the build steps prevents it (#435) |
| `Could not setup PHP 8.x` | The PHP package mirror used by `setup-php` is unavailable | Rerun later. If it keeps failing, tell `@product-operations` |
| Playwright install fails with `File has unexpected size … Mirror sync in progress?` | Same mirror problem during `apt-get update` | Rerun later |
| One test fails on one leg and passes on retry | Flaky test, mostly in Commercial | Only "failed" counts, not "flaky" |
| The same test fails on every PHP version of one Shopware version | Real failure | Rerun that cell with `custom`. Use `baseline` with `baseline_grep` to run it without the plugin and see whether the plugin causes it |
| The app-compatibility check fails | The plugin blocks something real apps commonly do (`tests/acceptance-compat/`) | Treat it as a release blocker |

Before filing an issue, check the open issues and PRs in this repository for the same area.

## Things that are easy to get wrong

- **Commercial test suite ref.** SwagCommercial release tags strip `tests/`, so the pipeline checks out the parent commit of the installed Commercial tag to get matching specs. Don't point it at `trunk`: newer specs can fail against an older Commercial build.
- **Commercial on 6.6.** SwagCommercial's 6.6 releases lag behind core, so the 6.6 Commercial legs run on core 6.6.10.8, which supports PHP up to 8.4. The plugin itself is still tested on the latest 6.6 core through the platform legs.
- **Locale per suite.** Platform runs with `LANG=en-GB.UTF-8` and Commercial with `LANG=en-DE.UTF-8`. The 6.6 platform specs expect GBP and the United Kingdom; the Commercial specs expect EUR.
- **`@FirstRunWizard` is always excluded.** It needs the store API, which CI can't reach. It fails the same way without the plugin.
- **Node version.** The suites target Node 20 (`node_version` input). `node_options` only applies to the Playwright run, not to the Administration build.
- **Fixed versions.** The `*.latest` legs resolve to the newest released tag automatically. The earliest legs (6.7.0.0, 6.6.1.0) and the 6.5 leg are fixed.

## Secrets

| Secret | Used for |
|---|---|
| `COMMERCIAL_LICENSE_KEY` | Licensing SwagCommercial in the Commercial legs. Without it the Commercial legs can't run |
| `SLACK_WEBHOOK_URL` | Nightly result and manual runs with `notify` |
| `PLAYWRIGHT_TRACES_UPLOAD_ROLE_ARN` | Uploading Playwright traces |

## Ownership

The current Patch/Security Release QA coordinator (see the QOps Responsibilities canvas) watches the nightly: rerun setup failures, ticket real failures.
