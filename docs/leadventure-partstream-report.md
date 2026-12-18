# Report to LeadVenture — PartStream integration

Status: draft 2026-12-18, to be sent by Pfeffermond. Record replies and outcomes below.
Background: `known-issues.md` #1, #5, #7, #14; decision D8; roadmap "PartStream endpoint hardening".

---

**Subject: PartStream integration quad-teile24.de – findings while preparing a Shopware update**

Hi team,

We're preparing a Shopware update for quad-teile24.de (6.7.4.0 → 6.7.17.1) and set up a local copy of the shop for testing. While going through the PartStream integration (`LeadPartstream` 1.0.0), we came across a few points we wanted to share with you. We haven't changed anything in your plugin.

**1. Security issue: price handling in `/partsapi` (priority)**
As far as we can see, `PartsapiController` stores the `ariprice` value from the request as the product price, without checking it against ARI. On our local copy, a plain HTTP request outside the catalogue was enough to change the price of an existing product. No login or key is needed, and it applies to any product whose number matches `arisku`, including regular shop products. We did not test this against the live shop.

A detail that might help: the assembly path is part of `arireturnurl`, and ARI's assembly data contains the parts with their prices. Since this affects live prices, we'd appreciate a short note on how and when you plan to address it.

**2. New manufacturer: Sportiva**
We've created the manufacturer in Shopware, ID `01a28aed545a7b6ab0307252bb49308e`. Please add it to the brand mapping together with the brand code ARI uses for Sportiva, and let us know that code; we need it for our parts search.
- Also: does ARI send Ski-Doo parts as `BRP_SKI` or as `BRP`? `BRP_SKI` currently has no mapping.

**3. Smaller things we noticed**
- **`/partstream` returns HTTP 500 on Shopware 6.7.** `services.xml` calls `setTwig()`, which was removed in 6.7. Our catalogue runs through a CMS template, so this doesn't affect the live shop.
- **Growing log file.** `tasklog.txt` in the plugin folder grows continuously (about 11,000 entries since 03/2025).
- **Leftover example code.** The admin module imports `swag-example` pages that don't exist.

We'll test the update locally and will let you know if anything comes up with the plugin.

Best regards
[Name]

---

## Replies and outcome
- (none yet)
