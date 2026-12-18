const assert = require('node:assert/strict');
const { before, describe, it, mock } = require('node:test');
const { readFileSync } = require('node:fs');
const { resolve } = require('node:path');

describe('sw-dashboard-index security update override', () => {
    let override;

    before(async () => {
        override = mock.fn();
        global.Shopware = { Component: { override } };

        // Evaluated from a data: URL so the Shopware global exists before the module body runs. The template is
        // only rendered by the Administration and asserted on below.
        const source = readFileSync(resolve(__dirname, 'index.js'), 'utf8').replace(
            /import template from '[^']+';/,
            "const template = 'template';",
        );

        await import(`data:text/javascript,${encodeURIComponent(source)}`);
    });

    it('overrides the dashboard with the plugin template', () => {
        assert.equal(override.mock.callCount(), 1);
        assert.deepEqual(override.mock.calls[0].arguments, [
            'sw-dashboard-index',
            { template: 'template' },
            9999,
        ]);
    });

    it('renders the update banner above the welcome text', () => {
        const template = readFileSync(resolve(__dirname, 'sw-dashboard-index.html.twig'), 'utf8');

        assert.match(
            template,
            /{% block sw_dashboard_index_content_intro_card %}\s*{% block sw_dashboard_index_swag_security_update_banner %}\s*<swag-security-update-banner \/>\s*{% endblock %}\s*{% parent %}/,
        );
    });
});
