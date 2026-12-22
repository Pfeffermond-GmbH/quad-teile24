# Architecture

Shopware 6.7 shop with one storefront sales channel ("Quad-Teile 24"). All customizations are Shopware plugins in `custom/plugins/`. There is no custom entity, no custom API and no external server-side integration.

## Plugin inventory
Types are defined in `CLAUDE.md` (decision D7). Versions as on live on 2026-12-22 (after Update 1); all are installed and active on live and locally (except the app, see below).

| Plugin | Type | Version | Vendor | License | Purpose |
|---|---|---|---|---|---|
| `LeadPartstream` | custom (maintained by LeadVenture, D8) | 1.0.0 | LeadVenture | MIT | ARI PartStream integration |
| `PfOrderConfirmation` | custom | 1.1.0 | Pfeffermond | MIT | Order confirmation document type |
| `PfQuoteDocument` | custom | 1.1.0 | Pfeffermond | MIT | Quote document type |
| `zenitPlatformHorizonSet1` | custom (child theme on vendor base) | 4.3.0 | Zenit / project | proprietary base | Child theme with all shop customizations (D2) |
| `zenitPlatformHorizon` | third-party | 5.11.2 (before Update 1: 5.4.2) | Zenit Design | proprietary | Parent theme |
| `zenitPlatformChildThemeGenerator` | third-party | 3.0.0 | Zenit Design | proprietary | Child theme generator (admin tool) |
| `IwvPartialDocuments` | third-party | 1.7.1 | IWV Digitalagentur | proprietary | Documents for partial order quantities |
| `MelomCustomerGroupTax` | third-party | 1.1.3 | Melomate | proprietary | Tax rules per customer group |
| `OvrMultiTracker` | third-party | 1.10.2 | OVR Engineering | proprietary | Tracking/analytics integrations |
| `PickwareDhl` | third-party | 3.29.2 (before Update 1: 3.10.2) | Pickware | proprietary | DHL shipping labels; ships its own `vendor/` (tracked) |
| `TmmsCmsElementPeriodRequestForm` | third-party | 1.3.4 | Deutsche Telekom MMS | proprietary | CMS element: request form with period |
| `WeloPlatformExportDocumentZip` | third-party | 4.0.1 | Webloupe | proprietary | Download order documents as ZIP |
| `FroshTools` | third-party | 3.2.2 | FriendsOfShopware | MIT | Admin system tools (system check, queues, logs) |
| `SwagPayPal` | shopware | 10.10.1 (before Update 1: 10.2.0; known issue #18) | Shopware | MIT | PayPal payments; also required via root `composer.json` (path package) |
| `SwagPlatformSecurity` | shopware | 4.0.21 | Shopware | MIT | Security fixes for the core |
| `SwagExtensionStore` | shopware | 7.0.2 | Shopware | MIT | Store integration in the admin |
| `SwagMigrationAssistant` | shopware | 15.0.3 | Shopware | MIT | Data migration (presumably from the old shop) |
| App `SwagAnalytics` (`custom/apps`) | shopware | 2.17.3 | Shopware | MIT | Shopware Analytics; registers with an external Shopware service — **not installed locally** |

Purposes of third-party plugins are taken from their labels; check details in the vendor documentation.

## Theme inheritance
```
@Storefront → zenitPlatformHorizon (vendor parent) → @Plugins → zenitPlatformHorizonSet1 (project child theme)
```
Defined in `zenitPlatformHorizonSet1/src/Resources/theme.json` (`views`, `style`, `script`, `asset`, `configInheritance`).

### Child theme customizations (`zenitPlatformHorizonSet1`)
| Area | Files |
|---|---|
| Header search modal with two tiles: parts search (manufacturer + part number) and classic search | `views/storefront/layout/header/{header,search}.html.twig`, `page/search/search-ersatzteile.html.twig`, `dist/assets/data/q24manufacturer.json` |
| ARI PartStream catalogue (CMS-embedded) | `views/storefront/page/custom/ari-partstream-catalogue.html.twig` |
| Spare-parts FAQ (schema.org FAQ markup) | `views/storefront/page/custom/faq-ersatzteile.html.twig` |
| GPSR manufacturer info on product detail page (custom field `custom_gpsr_`) | `views/storefront/component/buy-widget/buy-widget.html.twig` |
| Cart line item shows delivery time instead of date | `views/storefront/component/line-item/element/delivery-date.html.twig` |
| Styles, Oswald font, brand images | `app/storefront/src/scss/base.scss`, `dist/assets/` |
| Search tile behaviour, PartStream CMS block visibility (jQuery-based, hand-written) | `app/storefront/dist/storefront/js/zenit-platform-horizon-set1/zenit-platform-horizon-set1.js` |
| Texts | `snippet/de_DE/storefront.de-DE.json` (`zenChild.*`) |

### Styling maintained in the admin (not in the repo)
Besides the child theme, part of the storefront styling lives in the database and is edited in the admin:
- **Custom CSS** of the Horizon plugin (Extensions → Horizon → configuration, `system_config` key `zenitPlatformHorizon.config.customCss`, active): header layout (variant A since 2026-12-22: dark 34 px strip with only the QUADDRIVER link from the marketing text, hidden on phones, logo/navigation/icons on one line, menu button order up to 1199 px), ARI PartStream widget styling, promotions (e.g. `.weihnachten-promo`), tables. Current reference copy: `docs/custom-css/horizon-custom-css.css` (Update 1 state plus the checkout header and top-bar fixes of 2026-12-22, `docs/custom-css/2026-12-22-checkout-and-header.diff`); it can drift because it is edited on live.
- **Theme configuration** of "Horizon Set 1" (Themes → Horizon Set 1, `theme.config_values`): colours, fonts, header height/padding, logo size, navigation spacing etc.
- **Sales channel** "Startseite konfigurieren": whether "Home" appears in the main navigation (Horizon ≥ 5.5 no longer has its own switch).

Rule of thumb: fixes for theme/vendor behaviour go into the child theme (versioned); shop-specific look and campaign styling stays in the custom CSS. Before editing either on live, save the current value.

## LeadPartstream — ARI PartStream integration
ARI PartStream is an external parts-catalogue widget (`services.arinet.com/PartStream`) loaded in the browser.

Flow:
1. The catalogue (CMS template `ari-partstream-catalogue.html.twig` of the child theme) loads the ARI script with the app key. The plugin's own `/partstream` route is broken on 6.7 (known issue #14) and unused.
2. The widget loads assembly diagrams and prices via JSONP from `https://partstream.arinet.com/Parts/GetDetails` (parameters: `ariq` = assembly path, `arik` = app key, `aril` = price region `DE-EU`, `ariv` = page URL). Undocumented by ARI.
3. On "add to cart", ARI calls the global JS function `partstreamAddToCart(data)`; `data` is a URL-encoded string with `arisku`, `aribrand`, `aridescription`, `ariprice` (gross), `ariqty` and `arireturnurl` (catalogue URL whose `#` fragment is the assembly path). It carries no signature, so the shop cannot verify the price from it.
4. The browser posts it to `POST /partsapi` (`PartsapiController`).
5. The controller looks up the product by `productNumber = arisku`:
   - exists → updates its gross/net price (default currency) → `status: UPD`;
   - missing → creates a product (name, price, tax, stock, delivery time, category from plugin config; manufacturer mapped from `aribrand`; visible in the current sales channel) → `status: INS`.
6. Response `{status, id, quantity}`; the browser fills a hidden form and posts to `/checkout/line-item/add`.

Plugin config (`LeadPartstream.config.*`): `apikey`, `psstock`, `pstax`, `pscategory`, `psdelivery`.
Manufacturer mapping (hard-coded Shopware manufacturer IDs of the live database, so locally parts get no manufacturer): `KYG`, `BRP`, `BRP_SEA`, `YAM`/`YAME`; any other code → no manufacturer (no GPSR info). Sportiva (manufacturer ID `01a28aed545a7b6ab0307252bb49308e`) requested from LeadVenture 2026-12-18, brand code pending; it then also needs an entry in the child theme's `q24manufacturer.json`.
Data written: `product`, `product_price` (via price JSON), `product_visibility`, `product_category`.

Security: see `known-issues.md` #1 — the endpoint is unauthenticated and trusts the client price.

## PfOrderConfirmation / PfQuoteDocument — document types
Both add a document type rendered like the invoice with its own headline and number range:

| Plugin | Technical name | Number range | Template |
|---|---|---|---|
| PfOrderConfirmation | `order_confirmation` | `document_order_confirmation` | `@PfOrderConfirmation/documents/order_confirmation.html.twig` |
| PfQuoteDocument | `quote` | `document_quote` | `@PfQuoteDocument/documents/quote.html.twig` |

Each: a renderer tagged `document.renderer`, an `*OrdersEvent` dispatched after loading orders, and two migrations creating `document_type` (+ translations), `document_base_config` (+ sales channel link) and the number range. Templates extend `@Framework/documents/invoice.html.twig`.

## Dependencies
- Shopware core, storefront, administration, elasticsearch pinned to 6.7.17.1 in the root `composer.json` (plugins declare `^6.7`; LeadPartstream `^6.6 || ^6.7`).
- `swag/paypal` 10.10.1 (PayPal): path package in `custom/plugins/SwagPayPal`, required via the root `composer.json`.

## Background processing
The admin worker is disabled (`config/packages/shopware.yaml`). Message queue (`messenger:consume async low_priority`) and scheduled tasks (`scheduled-task:run`) run via cron on live and as DDEV daemons locally (`.ddev/config.yaml`). Document generation, mails and indexing depend on them.
- `shopware/elasticsearch` is installed but disabled on live (`SHOPWARE_ES_ENABLED=0`); product search uses MariaDB.
- External, browser-side only: ARI PartStream script.
- No third-party composer or npm packages in custom plugins.
