# Report to LeadVenture — PartStream integration

Status: **sent 2026-12-21** by Pfeffermond (Marc Chuderski) to LeadVenture (Genti), as a follow-up to the Sportiva import data mail. Record replies and outcomes below.
Background: `known-issues.md` #1, #5, #7, #14; decision D8; roadmap "PartStream endpoint hardening".

---

As sent (to Genti, LeadVenture), headings in bold:

Hi Genti,

I am writing to follow up on my last email with the complete Sportiva data for the import. There is one more topic to discuss.

While preparing a Shopware update for quad-teile24.de, we reviewed the PartStream integration (LeadPartstream 1.0.0) to check its compatibility. In short, it is compatible, but we came across some other issues. We haven't changed anything in your plugin. Please see the details below.

**Security issue in /partsapi (urgent)**
- The endpoint takes the price (ariprice) from the request and saves it as the product price, without checking it against ARI.
- No login or key is needed. It works for every product whose number matches arisku, including regular shop products.
- We confirmed this on our local copy: a plain HTTP request changed a product's price. We did not test it against the live shop.
- A possible fix: arireturnurl contains the assembly path, and ARI's assembly data contains the parts with their prices. The price can be checked server-side against that.

Please could you let us know how and when you plan to resolve this issue? January would be a suitable time.

**Shopware update before Christmas**
- We'll update the shop from Shopware 6.7.4.0 to 6.7.17.1 before Christmas.
- We don't expect any compatibility issues with your plugin. It only uses standard Shopware core functions and we checked against the source that these are unchanged in 6.7.17.1.
- Your plugin doesn't need any changes for the update, and no analysis is needed from your side. This is just for your information for future releases.

**New manufacturer: Sportiva**
- We've created the manufacturer in Shopware, ID 01a28aed545a7b6ab0307252bb49308e.
- Please add it to the brand mapping and let us know the brand code ARI uses for Sportiva.
- Does ARI send Ski-Doo parts as BRP_SKI or as BRP? BRP_SKI currently has no mapping.

**Smaller things for a later release**
- /partstream returns HTTP 500 on Shopware 6.7, because services.xml calls setTwig(), which no longer exists. We don't use this route (our catalogue runs through a CMS template), so it can simply be removed.
- tasklog.txt in the plugin folder grows continuously (about 11,000 entries since 03/2025).
- The admin module imports swag-example pages that don't exist.

---

## Compatibility check LeadPartstream 1.0.0 → Shopware 6.7.17.1 (2026-12-21)

**Method:** static comparison of every Shopware API the plugin and the PartStream catalogue template (`zenitPlatformHorizonSet1/.../ari-partstream-catalogue.html.twig`) use, between `vendor/shopware` 6.7.4.0 and the tags `v6.7.17.1` of `shopware/core` and `shopware/storefront`. **Not done:** runtime test on a local 6.7.17.1 install (Docker was not running; updating needs the `update/6.7.17.1` branch and changes `composer.lock`). The mail states only the static result; the runtime test is part of Update 1 (live data copy, `setup.md`).

**Result: no incompatibility found; no change to the plugin needed for the update.**

| Area | Used by | 6.7.4.0 → 6.7.17.1 |
|---|---|---|
| `Plugin` lifecycle methods, `UninstallContext::keepUserData()` | `LeadPartstream.php` | signatures unchanged |
| `StorefrontController::renderStorefront()`, `setContainer()` | both controllers | unchanged; `setTwig()` absent in both versions (known issue #14, behaviour unchanged) |
| `EntityRepository::search/update/create`, `Criteria`, `EqualsFilter`, `Context::createDefaultContext()`, `Uuid::randomHex()`, `Defaults::CURRENCY`, `ProductVisibilityDefinition::VISIBILITY_ALL`, `SystemConfigService::get()`, `SalesChannelContext::getSalesChannelId()`, `TaxEntity::getTaxRate()` | `PartsapiController` | signatures and values unchanged; none deprecated |
| Services `product.repository`, `tax.repository`, `product_manufacturer.repository`, `SystemConfigService` | `services.xml` | unchanged |
| Product write: new field `product.type` | `insertProduct()` | `Required` only with feature flag `v6.8.0.0`; on create `ProductDefinition::getDefaults()` sets `physical`. No impact in 6.7; relevant again for 6.8 |
| JSON body → request params (`JsonRequestTransformerListener`), XHR route check (`StorefrontSubscriber::preventPageLoadingFromXmlHttpRequest`) | `POST /partsapi` | identical logic |
| `POST /checkout/line-item/add` (`addLineItems`), route `frontend.cart.offcanvas`, JS plugin `AddToCart` on `[data-add-to-cart]` | catalogue template | identical / still registered |
| Twig blocks `base_content`, `base_main_inner` | plugin templates | still present |
| Symfony 7.3 → 7.4 | routing attribute `Symfony\Component\Routing\Attribute\Route`, `Request::request/query->get()` | unaffected (the plugin doesn't use the deprecated `Request::get()`) |

Out of scope, unchanged by the update: security issue #1 and the other known issues; the admin/storefront example leftovers (#7) only matter if the admin or storefront is rebuilt, independent of the version.

## Replies and outcome
- 2026-12-21 — Sent. Asked for a fix plan for #1 (January suggested), the Sportiva brand code and the Ski-Doo code. Awaiting reply.
