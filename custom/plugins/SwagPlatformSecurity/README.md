# SwagPlatformSecurity

## Add a new Fix

* Create a new class which extends `Swag\Security\Components\AbstractSecurityFix` in `src/Fixes` in a folder named after the security advisory. eg `src/Fixes/GHSA3cppfv95mpr5/SsrfDocumentGenerationFix.php`
* This class needs to be listed in the parameter `SwagPlatformSecurity.knownIssues` in `src/Resources/config/services.php`
* Adjust the snippets for the administration `src/Resources/app/administration/src/module/sw-settings-security/snippet/de-DE.json`
* Register the class in the DI with tag `kernel.event_subscriber` when you have overridden `getSubscribedEvents` and add tag `swag.security.fix` with argument `ticket` pointing to the created class
* Register js fixes in `/src/Resources/app/administration/src/main.js` `import './fixes/GHSAxxxx';`

### DI Tag `swag.security.fix`

When the given ticket to the tag is inactive, all services will be removed.

### General hardening without an advisory

Use a stable descriptive identifier such as `HARDENING-RECOVERY-ASSOCIATIONS` as the ticket returned by `getTicket()`.
Register it through the same fix registry, activation tags, and affected-version bounds as advisory fixes.
Provide translated labels prefixed with "Hardening" and omit the snippet's `link` when there is no public reference.
The settings page only displays an advisory link when a link snippet exists.
Keep the identifier stable after release because saved activation settings use it as their key.

## How can I check if my fix is active?

For PHP use `\Swag\Security\Components\State` and call `isActive` method with your Ticket number.

For Admin use `swagSecurityState` service like so

```javascript
let swagSecurityState = Shopware.Service('swagSecurityState');

swagSecurityState.isActive('GHSA-abcd-1234-efgh')
```
## How to publish a js fix

* Be sure you have registered your entrypoint in  `/src/Resources/app/administration/src/main.js`
* Install the plugin on your platform dev
* run ``./psh.phar administration:build`
* The file `/Resources/public/administration/js/swag-platform-security.js` should have changed (search for your issue key)

### Commit without build files

Do not commit the file `/Resources/public/administration/js/swag-platform-security.js` since the pipelines builds the js files.

### Faking the Shopware version

To fake the Shopware version, add e.g. `SHOPWARE_FAKE_VERSION=6.4.20.1` to the `.env` file of your project.

## Versioning & Compatibility

| Branch | Plugin version | Shopware versions |
|--------|----------------|-------------------|
| trunk  | 4.x            | 6.7 - 6.7.x       |
| 3.x    | 3.x            | 6.6 - 6.6.x       |
| 2.x    | 2.x            | 6.5 - 6.5.x       |
| 1.x    | 1.x            | 6.4.x             |

For more information see this [ADR](./adr/2023-03-28-new-adding-a-new-fix-strategy.md)

## Releasing

To release a new version of the plugin, please follow these steps:
* merge all needed fixes to the correct branches (see table above)
* check if the `CHANGELOG.md` is up to date and contains all changes for the new version
* adjust the plugin version in `composer.json`
* Merge changes to changelog and `composer.json` to the corresponding branches
* checkout the release branch you want to release locally (make sure you are on the latest version of the branch)
* create a tag for the new version `git tag vX.Y.Z"` and push the tags `git push --tags`
* In [Github actions tab run](https://github.com/shopware/SwagPlatformSecurity/actions/workflows/release.yml) the `Release` workflow on the correct tags, the release workflow will automatically push the release to the extension store and create a release in Github with the changelog as description.

## Acceptance tests

The Acceptance pipeline runs the platform and Commercial ATS with the plugin installed, nightly and for every release. See [docs/acceptance-pipeline.md](docs/acceptance-pipeline.md) for when it runs, how to read a red run and what is easy to get wrong.
