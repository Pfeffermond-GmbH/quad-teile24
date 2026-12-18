# 4.0.21

This release contains critical security fixes. Please update the Shopware 6 Security Plugin as soon as possible. Check the affected-version guidance and follow the applicable update instructions to protect your installation. To reduce the risk to systems that have not yet been updated, further technical details will be published once users have had an opportunity to apply the update.

# 4.0.20

This release contains critical security fixes. Please update the Shopware 6 Security Plugin as soon as possible. Check the affected-version guidance and follow the applicable update instructions to protect your installation. To reduce the risk to systems that have not yet been updated, further technical details will be published once users have had an opportunity to apply the update.

# 4.0.19

This release contains critical security fixes. Please update the Shopware 6 Security Plugin as soon as possible. Check the affected-version guidance and follow the applicable update instructions to protect your installation. To reduce the risk to systems that have not yet been updated, further technical details will be published once users have had an opportunity to apply the update.

# 4.0.18

- Fixed DAL definition validation crashing for attribute-based entities patched by the Security Plugin.

# 4.0.17

- Added fix for [GHSA-4frp-8844-m589](https://github.com/shopware/shopware/security/advisories/GHSA-4frp-8844-m589). Extends aggregation name and range aggregation key validation to also reject quotes, semicolons, backslashes, and the double-dash and `/* */` SQL comment markers before the SQL query is built.
- Added fix for [GHSA-28fx-g7qc-7c24](https://github.com/shopware/shopware/security/advisories/GHSA-28fx-g7qc-7c24). Admin Extension API repository handlers no longer expose the admin auth token to apps. Search and get requests ignore a `cacheKey` in the app context, read results no longer contain the auth token, and save, save all and delete resolve to `null`.
- Added fix for [GHSA-g8r6-cxw8-f75w](https://github.com/shopware/shopware/security/advisories/GHSA-g8r6-cxw8-f75w). An integration that sends the `sw-app-user-id` header keeps its own identity on the Admin API, and the header only narrows its permissions to those of the named user. Naming an inactive or unknown user grants no permissions, naming an administrator narrows nothing, and active app integrations keep their existing delegation, but routes that act on the signed-in user reject every integration, including an app that names a user. Unlike the core fix, a deactivated app is not rejected, and on 6.7.16.0 cached MCP tool results of one integration are no longer separated per named user. On Shopware versions before 6.7.13.0 a user created without an explicit `active` flag is inactive by default and therefore grants nothing when named.
- Added fix for [GHSA-4v6j-jh9j-pmch](https://github.com/shopware/shopware/security/advisories/GHSA-4v6j-jh9j-pmch). The extension upload refuses archives with a document type in any XML file before core reads them, and the manifest factory refuses manifests that declare one, so an administrator who may upload extensions can no longer read local files through a crafted app manifest (XML external entity injection).
- Added fix for [GHSA-4v2w-jpmg-wp82](https://github.com/shopware/shopware/security/advisories/GHSA-4v2w-jpmg-wp82).
  API responses and Store API searches consistently respect field visibility restrictions.
  Admin API and Store API requests, and app scripts using `services.repository` or `services.store`, ignore requested associations that are not visible in the caller's API scope, including their nested criteria, and emit a deprecation notice in debug mode.
  Associations already added by server code are preserved.
  Selections in `fields` that traverse a non-visible association are also ignored with a debug deprecation notice, while valid selections and fields added by server code are preserved.
  If no field selections remain, the normal read behavior applies, with API response visibility still enforced.
  Remove non-visible associations and field selections that traverse them from requests before upgrading to Shopware 6.8, which rejects them with HTTP 400 and `FRAMEWORK__ACCESSOR_NOT_ALLOWED`.
  Filters, sorting and aggregations retain their existing validation.
  Store API entity aggregations whose definition does not match their field remain rejected with `FRAMEWORK__ACCESSOR_NOT_ALLOWED` and HTTP status 400.
  Entity aggregations in the Admin API and in app scripts also require the read privilege of the aggregated entity.
- Added fix for [GHSA-59j5-8mv2-2fc5](https://github.com/shopware/shopware/security/advisories/GHSA-59j5-8mv2-2fc5). Twig templates can no longer call methods that change the request context or the request (adding an extension to the context stays possible), and the `repository` and `writer` script services use a fresh app context for every call.
- Added fix for [GHSA-x6mg-frx2-6p8j](https://github.com/shopware/shopware/security/advisories/GHSA-x6mg-frx2-6p8j). App files, such as the App, payment method, shipping method and flow action icons, are only read when they are located inside the App directory.
- Added fix for [GHSA-3q8x-6fc9-5428](https://github.com/shopware/shopware/security/advisories/GHSA-3q8x-6fc9-5428). Admin API writes reject a media or thumbnail `path` that is not a strict external http(s) URL (`CONTENT__MEDIA_ILLEGAL_PATH`) and an invalid media `fileName`, while unchanged stored values are still accepted. Clone overwrites (`FRAMEWORK__API_INVALID_CLONE_OVERWRITE`), the external link action and the external thumbnail action apply the same rules. Stored values are not rewritten, so operators should check existing media and thumbnails for relative paths containing `..`, `\` or a leading `/`, and for http(s) paths with dot segments, `\`, `%2e` or no host.
- Added fix for [GHSA-23g6-m65m-5qcg](https://github.com/shopware/shopware/security/advisories/GHSA-23g6-m65m-5qcg). `POST /api/_action/media/presign-upload` and `POST /api/_action/media/{mediaId}/finalize-upload` now require `media:update`, and preparing an upload without a `mediaId` additionally requires `media:create`. Integrations with manually assigned privileges must add the respective privilege to their ACL role. When `finalize-upload` fails for a media without a file, the media and the uploaded file are only removed if the caller also holds `media:delete`; otherwise the request fails with `CONTENT__MEDIA_PRESIGNED_UPLOAD_FINALIZE_FAILED` and the media stays without a file.
- Clone overwrites now use DAL preflight validation for field protection and nested create/update permissions for [GHSA-cxvc-pqr3-g5cq](https://github.com/shopware/shopware/security/advisories/GHSA-cxvc-pqr3-g5cq) on Shopware 6.7, preserving association payloads, null suppression and legacy promotion resets.
- Added fix for [GHSA-phg9-8v2j-g4c4](https://github.com/shopware/shopware/security/advisories/GHSA-phg9-8v2j-g4c4). Public media no longer accepts HTML, and uploads reject active content types that do not match their extension. Storefront document responses receive an enforcing Content Security Policy.
- Fixed the ticket of the fix for [GHSA-9v82-vcjx-m76j](https://github.com/shopware/shopware/security/advisories/GHSA-9v82-vcjx-m76j), which was misspelled as `GHSA-9v82-vcjxm-76j`. The dashboard warning no longer lists this advisory as critical while the fix is active. An existing setting for the fix is kept.
- Added recovery association hardening for Shopware versions before 6.7.16.1, removing the incoming user and customer recovery associations while preserving recovery mail and password-reset handling. Remove criteria using the `user.recoveryUser` or `customer.recoveryCustomer` associations, which were removed in a security update.
- Added fix for [GHSA-7fcf-wrcg-gcgf](https://github.com/shopware/shopware/security/advisories/GHSA-7fcf-wrcg-gcgf). A non-admin Admin API caller may change or delete only their own user and access keys, and may not change or delete an admin integration. The user of an access key can no longer be changed after the key was created, also not by administrators.
- Added a warning to the top of the Administration dashboard when a newer Security Plugin version is available. If the shop misses a Shopware security release and is still affected by a vulnerability fixed there, the warning is shown as critical and lists those vulnerabilities.
- Added fix for [GHSA-fmvh-847r-3hmq](https://github.com/shopware/shopware/security/advisories/GHSA-fmvh-847r-3hmq). Rejects Store API aggregation fields that merge an `extensions` segment into another field before the query is built.

# 4.0.16

## Not a security release — no new security fixes

- Fixed product and promotion duplication on affected Shopware versions. Product child counts are preserved and promotion usage counters are reset on clones.
- Fixed Security Plugin compatibility with Shopware 6.7.0.0–6.7.2.x. The app URL change security fix now passes the Shopware version to the legacy move strategy, preventing container compilation failures.

# 4.0.15

- Added fix for [GHSA-mch6-932v-3cm8](https://github.com/shopware/shopware/security/advisories/GHSA-mch6-932v-3cm8). Newsletter subscription activation now consistently enforces configured double-opt-in requirements.
- Added fix for [GHSA-p589-2ff8-3wfw](https://github.com/shopware/shopware/security/advisories/GHSA-p589-2ff8-3wfw). Admin API clone operations reject User and Integration records with `403` and reject overwrites of write-protected fields, while retaining copied write-protected fields.
- Added fix for [GHSA-2qxr-vvj4-5934](https://github.com/shopware/shopware/security/advisories/GHSA-2qxr-vvj4-5934). Rejects backticks, question marks, colons, and control characters in aggregation names and range aggregation keys before the SQL query is built.
- Added fix for [GHSA-r432-q883-wgvf](https://github.com/shopware/shopware/security/advisories/GHSA-r432-q883-wgvf). Webhook payloads and customer API responses no longer expose sensitive event data, and `checkout.customer.deleted` requires `customer:read`.
- Added fix for [GHSA-8xfc-pww7-3rm5](https://github.com/shopware/shopware/security/advisories/GHSA-8xfc-pww7-3rm5). The profile update route (`PATCH /api/_info/me`) now accepts `avatarMedia` only as an id reference (`{"id": "<media-id>"}`).

# 4.0.14

- Fixed the Twig callable security patch on Shopware 6.7.8.0–6.7.13.0. SEO URL generation no longer registers core Twig extensions twice.
- Fixed Administration startup on Shopware 6.7. The Security plugin now reads active fixes from the supported Administration context store.

# 4.0.13

- Added fix for [GHSA-6qhw-38wm-7g7h](https://github.com/shopware/shopware/security/advisories/GHSA-6qhw-38wm-7g7h). Restricts PHP callables in the Twig `find` filter and the `has some`/`has every` operators to the allowed function list.
- Added fix for [GHSA-xj2c-8fw5-mr6m](https://github.com/shopware/shopware/security/advisories/GHSA-xj2c-8fw5-mr6m). Builds Administration password recovery links from the configured `APP_URL` unless trusted hosts are configured.
- Added fix for [GHSA-xrcf-c96g-q5hr](https://github.com/shopware/shopware/security/advisories/GHSA-xrcf-c96g-q5hr). Restricts custom entity and field names to valid SQL identifiers before schema generation.
- Added fix for [GHSA-p37c-pm9p-7vm5](https://github.com/shopware/shopware/security/advisories/GHSA-p37c-pm9p-7vm5). Rejects control characters in Store API aggregation names before queries are built.
- Added fix for [GHSA-4wpv-5fvv-c3xp](https://github.com/shopware/shopware/security/advisories/GHSA-4wpv-5fvv-c3xp). Validates ACL role data written through the Admin API.
- Added fix for [GHSA-mwvm-68w4-32gq](https://github.com/shopware/SwagPayPal/security/advisories/GHSA-mwvm-68w4-32gq). Prevents PayPal order IDs from being reused for another order on affected PayPal versions.
- Added fix for [GHSA-674c-5376-96rv](https://github.com/shopware/shopware/security/advisories/GHSA-674c-5376-96rv). Applies product review visibility rules to nested `productReviews` associations.
- Added fix for [GHSA-p67w-3mq7-rw2g](https://github.com/shopware/shopware/security/advisories/GHSA-p67w-3mq7-rw2g). Validates direct media file-extension writes against the configured public and private extension allowlists on affected Shopware versions from 6.7.1.0.
- Added fix for [GHSA-fgjq-45xv-rj8r](https://github.com/shopware/shopware/security/advisories/GHSA-fgjq-45xv-rj8r). Pins media import requests to the address that passed URL validation.
- Added fix for [GHSA-rrc3-p9vx-5373](https://github.com/shopware/shopware/security/advisories/GHSA-rrc3-p9vx-5373). Validates webhook and App System targets and pins each connection to its checked DNS address.
- Added fix for [GHSA-f497-xgx3-22hq](https://github.com/shopware/shopware/security/advisories/GHSA-f497-xgx3-22hq). Rate-limits invalid guest document deep-link authentication attempts.
- Limited the Administration media upload override for [GHSA-xvhc-gm7j-mhmc](https://github.com/shopware/shopware/security/advisories/GHSA-xvhc-gm7j-mhmc) to affected Shopware versions, preventing it from overriding fixed core behavior.

# 4.0.12

- Improved the SVG validator for [GHSA-xvhc-gm7j-mhmc](https://github.com/shopware/shopware/security/advisories/GHSA-xvhc-gm7j-mhmc). The validator now accepts additional safe SVG metadata, namespace, doctype, embedded raster image, font, and animation cases while keeping active or external content blocked.

# 4.0.11

- Fixed the [GHSA-gq96-5pfx-f4vc](https://github.com/shopware/shopware/security/advisories/GHSA-gq96-5pfx-f4vc) fix on Shopware versions prior to 6.7.9.0. The core `MediaUploadService` constructor only gained the thumbnail repository arguments in 6.7.9.0, so on older versions the patched service received the `FileUrlValidator` in the wrong position (`Argument #6 ($thumbnailRepository) must be of type EntityRepository, FileUrlValidator given`) and every media upload failed with HTTP 500. The patched service now forwards the original core arguments verbatim, staying compatible across the whole affected range (6.7.0.0 – 6.7.10.0).

# 4.0.10

- Added fix for [GHSA-f8q6-3g5w-jjr6](https://github.com/shopware/shopware/security/advisories/GHSA-f8q6-3g5w-jjr6)
- Added fix for [GHSA-9v5m-39wh-5chq](https://github.com/shopware/shopware/security/advisories/GHSA-9v5m-39wh-5chq) (payment processing without customer check). The HandlePaymentMethod route is now decorated to verify the order belongs to the current customer before processing payment.
- Added fix for [GHSA-xvhc-gm7j-mhmc](https://github.com/shopware/shopware/security/advisories/GHSA-xvhc-gm7j-mhmc). Expanded the default SVG allowlist to cover the W3C SVG2 presentation attribute set, ARIA accessibility attributes, `lang`/`xml:lang`, and the structural elements `a`, `image`, `marker`, `metadata`, `switch`, `symbol`, and `view`. All value-level security checks (external `url(...)` rejection, `@import` block, event-handler rejection, fragment-only reference enforcement, foreign-namespace rejection, `LIBXML_NONET`) remain unchanged.
- Added fix for [GHSA-gq96-5pfx-f4vc](https://github.com/shopware/shopware/security/advisories/GHSA-gq96-5pfx-f4vc)
- Added fix for [GHSA-7w52-7jvm-m9vw](https://github.com/shopware/shopware/security/advisories/GHSA-7w52-7jvm-m9vw)
- Added fix for [GHSA-8v9p-g828-v98f](https://github.com/shopware/shopware/security/advisories/GHSA-8v9p-g828-v98f)
- Added fix for [GHSA-gv8p-48fr-4fxg](https://github.com/shopware/shopware/security/advisories/GHSA-gv8p-48fr-4fxg)
- Added fix for [GHSA-v39m-97p8-gqg7](https://github.com/shopware/shopware/security/advisories/GHSA-v39m-97p8-gqg7)
- Added fix for [GHSA-4x3x-869w-xx3m](https://github.com/shopware/shopware/security/advisories/GHSA-4x3x-869w-xx3m)

# 4.0.9

- Fixed compatibility with older commercial version for fix [GHSA-gqc5-xv7m-gcjq](https://github.com/shopware/shopware/security/advisories/GHSA-gqc5-xv7m-gcjq)

# 4.0.8

- Fixed compatibility with older commercial version for fix [GHSA-7vvp-j573-5584](https://github.com/shopware/shopware/security/advisories/GHSA-7vvp-j573-5584)

# 4.0.7

- Added fix for [GHSA-c4p7-rwrg-pf6p](https://github.com/shopware/shopware/security/advisories/GHSA-c4p7-rwrg-pf6p)

Introduces a secure, asynchronous app secret rotation feature to the app system, including both API and CLI interfaces.
Added a new API endpoint and command for rotating app secrets, implemented the underlying rotation logic, and adjusted the app registration process to support secret updates and dual signature confirmation.
This increases security by enforcing a two-step verification process during app re-registration, ensuring that only authorized parties can update app secrets.

- Added fix for [GHSA-gqc5-xv7m-gcjq](https://github.com/shopware/shopware/security/advisories/GHSA-gqc5-xv7m-gcjq)
- Added fix for [GHSA-7vvp-j573-5584](https://github.com/shopware/shopware/security/advisories/GHSA-7vvp-j573-5584)
- Added fix for [GHSA-64rg-pgjv-4v33](https://github.com/shopware/shopware/security/advisories/GHSA-64rg-pgjv-4v33)

# 4.0.6

- Added fix for [GHSA-7cw6-7h3h-v8pf](https://github.com/shopware/shopware/security/advisories/GHSA-7cw6-7h3h-v8pf)

# 4.0.5

- Added fix for [GHSA-6w82-v552-wjw2](https://github.com/shopware/shopware/security/advisories/GHSA-6w82-v552-wjw2)

# 4.0.4

- Added fix for [GHSA-2w46-vq8h-98vh](https://github.com/shopware/shopware/security/advisories/GHSA-2w46-vq8h-98vh)

# 4.0.3

- Fixed compatibility with CMS Extensions plugin

# 4.0.2

- Added fix for [GHSA-6wh5-mw9h-5c3w](https://github.com/shopware/shopware/security/advisories/GHSA-6wh5-mw9h-5c3w)
- Added fix for [GHSA-r2vg-hvjm-fg38](jhttps://github.com/shopware/shopware/security/advisories/GHSA-r2vg-hvjm-fg38)
- Added fix for [GHSA-27c9-vp3w-6ww8](jhttps://github.com/shopware/shopware/security/advisories/GHSA-27c9-vp3w-6ww8)
- Added fix for [GHSA-3cpp-fv95-mpr5](https://github.com/shopware/shopware/security/advisories/GHSA-3cpp-fv95-mpr5)

# 4.0.1

- Fixed compatibility for shopware versions <6.7.2.0

# 4.0.0

- Compatibility with Shopware 6.7
- Added fix for [GHSA-9v82-vcjx-m76](https://github.com/shopware/shopware/security/advisories/GHSA-9v82-vcjx-m76j)

# 3.0.8

- Added fix for NEXT-39918
- Added fix for NEXT-40390
- Improved fix for NEXT-37397

# 3.0.7

- Improve fix NEXT-37397

# 3.0.6

- Improved the NEXT-37527 to fix performance issues

# 3.0.5

- Fixed JavaScript errors occurring in the administration

# 3.0.4

- Added fixes for NEXT-37399
- Added fixes for NEXT-37398
- Added fixes for NEXT-37397

# 3.0.3

- Added search term max length configuration

# 3.0.2

- Fixed disabling security fixes in the Administration

# 3.0.1

- Fixed cart restoring on account login after previous account logout

# 3.0.0

- Shopware 6.6 compatibility
- Symfony 7 compatibility
- Added fixes for NEXT-34608

# 2.0.1

- Added fixes for NEXT-23915

# 2.0.0

- Shopware 6.5 compatibility

# 1.0.22

- Added fixes for NEXT-23325

# 1.0.21

- Added fixes for PPI-737

# 1.0.20

- Added fixes for NEXT-24679
- Added fixes for NEXT-24677
- Added fixes for NEXT-24667
- Added fixes for NEXT-23325
- Added fixes for NEXT-22891

# 1.0.19

- Bugfix for NEXT-23562 for 6.3.1.x

# 1.0.18

- Added fixes for NEXT-23562

# 1.0.17

- Added fixes for NEXT-23464

# 1.0.16

- Added fixes for NEXT-21077
- Added fixes for NEXT-21078
- Added fixes for NEXT-21034

- # 1.0.15

- Added fixes for NEXT-20305
- Added fixes for NEXT-20307

# 1.0.14

- Added fixes for NEXT-19276
- Added fixes for NEXT-19820

# 1.0.13

- Added fixes for NEXT-17527

# 1.0.12

- Added fixes for NEXT-16429
- Added fixes for NEXT-15681
- Added fixes for NEXT-15677
- Added fixes for NEXT-15675
- Added fixes for NEXT-15673
- Added fixes for NEXT-15671
- Added fixes for NEXT-15669

# 1.0.11
- Added fixes for NEXT-15858
-
- # 1.0.10
- Added fixes for NEXT-15183
- Added fixes for NEXT-14871
- Added fixes for NEXT-14883
- Added fixes for NEXT-14744

# 1.0.9

- Bugfix for NEXT-14923 Customers cannot login before v6.3.3.0

# 1.0.8

- Fixed problems with the .htaccess

# 1.0.7
- Added fixes for NEXT-14533
- Added fixes for NEXT-14482
- Added fixes for NEXT-14188

# 1.0.6
- Added fixes for NEXT-13664
- Added fixes for NEXT-13896

# 1.0.5
- Added fixes for NEXT-12824
- Bugfix for NEXT-13671 Customers cannot login in v6.3.3.1
- Bugfix for NEXT-13657 Documents cannot be downloaded
- Bugfix for NEXT-13451 Plugin manager login doesn't work

# 1.0.4
- Added fixes for NEXT-13371
- Added fixes for NEXT-13247

# 1.0.3
- Added fixes for NEXT-12230
- Added fixes for NEXT-9689

# 1.0.2
- Added fixes for NEXT-10909
- Added fixes for NEXT-10905

# 1.0.1
- Added fixes for NEXT-10624

# 1.0.0
- Initial release of the plugin for Shopware 6
