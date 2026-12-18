const assert = require('node:assert/strict');
const { before, describe, it, mock } = require('node:test');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');
const { pathToFileURL } = require('node:url');

const warningStatus = { level: 'warning', latestPluginVersion: '4.0.16' };

const criticalVulnerability = {
    severity: 'critical',
    summary: 'Webhook permission can bypass event ACLs',
    link: 'https://github.com/shopware/shopware/security/advisories/GHSA-r432-q883-wgvf',
};

describe('swag-security-update-banner', () => {
    let register;
    let configuration;

    function createVm({
        status = null,
        canUpdatePlugin = true,
        getUpdateStatus = () => Promise.resolve(warningStatus),
    } = {}) {
        return {
            status,
            acl: { can: mock.fn(() => canUpdatePlugin) },
            swagSecurityApi: { getUpdateStatus: mock.fn(getUpdateStatus) },
            $router: { push: mock.fn() },
        };
    }

    // The acl result is passed explicitly, so an undefined result is not replaced by a default
    function getBanner(status, canUpdatePlugin) {
        return configuration.computed.banner.call({
            status,
            acl: { can: () => canUpdatePlugin },
            getVulnerabilitySummary: configuration.methods.getVulnerabilitySummary,
        });
    }

    before(async () => {
        register = mock.fn();
        global.Shopware = { Component: { register } };

        // Evaluated from a data: URL so the Shopware global exists before the module body runs. Template and styles
        // are only processed by the Administration build, and a data: base cannot resolve relative paths.
        const source = readFileSync(resolve(__dirname, 'index.js'), 'utf8')
            .replace(/import template from '[^']+';/, "const template = 'template';")
            .replace(/import '[^']+\.scss';/, '')
            .replace(
                /from '(\.\.\/[^']+)'/g,
                (_, target) => `from '${pathToFileURL(resolve(__dirname, `${target}.js`)).href}'`,
            );

        await import(`data:text/javascript,${encodeURIComponent(source)}`);
        configuration = register.mock.calls[0].arguments[1];
    });

    it('registers the component with the security api and acl', () => {
        assert.equal(register.mock.calls[0].arguments[0], 'swag-security-update-banner');
        assert.equal(configuration.template, 'template');
        assert.deepEqual(configuration.inject, [
            'swagSecurityApi',
            'acl',
        ]);
        assert.deepEqual(configuration.data(), { status: null });
    });

    it('loads the update status when it is created', async () => {
        const vm = createVm();
        vm.loadStatus = configuration.methods.loadStatus;

        configuration.created.call(vm);
        await vm.swagSecurityApi.getUpdateStatus.mock.calls[0].result;

        assert.equal(vm.swagSecurityApi.getUpdateStatus.mock.callCount(), 1);
        assert.deepEqual(vm.status, warningStatus);
    });

    it('shows no banner when the update status cannot be loaded', async () => {
        const vm = createVm({
            status: warningStatus,
            getUpdateStatus: () => Promise.reject(new Error('Request failed')),
        });

        await configuration.methods.loadStatus.call(vm);

        assert.equal(vm.status, null);
        assert.equal(configuration.computed.banner.call(vm), null);
    });

    it('builds the banner from the update status', () => {
        const vm = createVm({ status: warningStatus });

        const banner = configuration.computed.banner.call(vm);

        assert.equal(banner.variant, 'attention');
        assert.equal(banner.showUpdateButton, true);
        assert.deepEqual(vm.acl.can.mock.calls[0].arguments, ['system.plugin_maintain']);
    });

    it('hides the update button without the plugin maintain privilege', () => {
        const vm = createVm({ status: warningStatus, canUpdatePlugin: false });

        assert.equal(configuration.computed.banner.call(vm).showUpdateButton, false);
    });

    it('opens the extension management to update the plugin', () => {
        const vm = createVm();

        configuration.methods.onUpdatePlugin.call(vm);

        assert.deepEqual(vm.$router.push.mock.calls[0].arguments, [{ name: 'sw.extension.my-extensions.listing.app' }]);
    });

    [
        undefined,
        null,
        {},
        { level: 'none' },
        { level: 'unknown' },
        { level: 'toString' },
    ].forEach((status) => {
        it(`shows no banner for ${JSON.stringify(status)}`, () => {
            assert.equal(getBanner(status, true), null);
        });
    });

    it('describes the warning banner', () => {
        const banner = getBanner(
            {
                level: 'warning',
                latestPluginVersion: '4.0.16',
                latestCoreSecurityRelease: null,
                vulnerabilities: null,
            },
            true,
        );

        assert.deepEqual(banner, {
            variant: 'attention',
            titleKey: 'swag-security-update-banner.warning.title',
            messageKey: 'swag-security-update-banner.warning.message',
            messageParams: { latestPluginVersion: '4.0.16' },
            vulnerabilitySummary: null,
            showUpdateButton: true,
        });
    });

    it('describes the critical banner with the fixed vulnerabilities', () => {
        const banner = getBanner(
            {
                level: 'critical',
                latestPluginVersion: '4.0.16',
                latestCoreSecurityRelease: '6.7.14.1',
                vulnerabilities: {
                    count: 1,
                    highestSeverity: 'critical',
                    vulnerabilities: [criticalVulnerability],
                },
            },
            true,
        );

        assert.deepEqual(banner, {
            variant: 'critical',
            titleKey: 'swag-security-update-banner.critical.title',
            messageKey: 'swag-security-update-banner.critical.message',
            messageParams: { latestPluginVersion: '4.0.16', coreVersion: '6.7.14.1' },
            vulnerabilitySummary: {
                key: 'swag-security-update-banner.critical.vulnerabilities',
                count: 1,
                severityKey: 'swag-security-update-banner.severity.critical',
                vulnerabilities: [criticalVulnerability],
            },
            showUpdateButton: true,
        });
    });

    it('describes the critical banner when the changelog could not be loaded', () => {
        const banner = getBanner(
            {
                level: 'critical',
                latestPluginVersion: '4.0.16',
                latestCoreSecurityRelease: '6.7.14.1',
                vulnerabilities: null,
            },
            true,
        );

        assert.deepEqual(banner.messageParams, { latestPluginVersion: '4.0.16', coreVersion: '6.7.14.1' });
        assert.equal(banner.vulnerabilitySummary, null);
    });

    it('describes the critical banner without a vulnerability summary for an empty list', () => {
        const banner = getBanner(
            {
                level: 'critical',
                latestPluginVersion: '4.0.16',
                latestCoreSecurityRelease: '6.7.14.1',
                vulnerabilities: { count: 0, highestSeverity: null, vulnerabilities: [] },
            },
            true,
        );

        assert.equal(banner.vulnerabilitySummary, null);
    });

    it('uses the summary without severity if no known severity was found', () => {
        const unratedVulnerability = { ...criticalVulnerability, severity: 'unrated' };

        const banner = getBanner(
            {
                level: 'critical',
                latestPluginVersion: '4.0.16',
                latestCoreSecurityRelease: '6.7.14.1',
                vulnerabilities: { count: 1, highestSeverity: null, vulnerabilities: [unratedVulnerability] },
            },
            true,
        );

        assert.deepEqual(banner.vulnerabilitySummary, {
            key: 'swag-security-update-banner.critical.vulnerabilitiesWithoutSeverity',
            count: 1,
            severityKey: null,
            vulnerabilities: [unratedVulnerability],
        });
    });

    [
        false,
        undefined,
        'true',
    ].forEach((canUpdatePlugin) => {
        it(`hides the update button for acl result ${JSON.stringify(canUpdatePlugin)}`, () => {
            assert.equal(
                getBanner({ level: 'warning', latestPluginVersion: '4.0.16' }, canUpdatePlugin).showUpdateButton,
                false,
            );
            assert.equal(
                getBanner({ level: 'critical', latestPluginVersion: '4.0.16' }, canUpdatePlugin).showUpdateButton,
                false,
            );
        });
    });
});
