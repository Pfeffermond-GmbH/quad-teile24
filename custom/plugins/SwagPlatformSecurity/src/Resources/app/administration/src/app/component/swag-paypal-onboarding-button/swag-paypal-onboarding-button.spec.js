/* eslint-env node */

const assert = require('node:assert/strict');
const { beforeEach, describe, it, mock } = require('node:test');

const securityFix = 'GHSA-9h6w-p6cr-fqx4';

describe('PayPal onboarding button security override', () => {
    let active;
    let isActive;
    let override;

    beforeEach(() => {
        delete require.cache[require.resolve('./index')];

        active = false;
        isActive = mock.fn(() => active);
        override = mock.fn();
        global.Shopware = {
            Component: { override },
            Service: mock.fn(() => ({ isActive })),
        };
    });

    it('does not register the override when the security fix is inactive', () => {
        // eslint-disable-next-line global-require
        require('./index');

        assert.deepEqual(isActive.mock.calls[0].arguments, [securityFix]);
        assert.equal(override.mock.callCount(), 0);
    });

    it('registers the override after the ones of SwagPayPal when the security fix is active', () => {
        active = true;

        // eslint-disable-next-line global-require
        require('./index');

        assert.deepEqual(
            override.mock.calls.map((call) => [
                call.arguments[0],
                call.arguments[2],
            ]),
            [
                [
                    'swag-paypal-onboarding-button',
                    Number.MAX_SAFE_INTEGER,
                ],
            ],
        );
    });

    [
        'live',
        'sandbox',
    ].forEach((mode) => {
        it(`ignores the merchant id of the ${mode} onboarding return url`, () => {
            active = true;

            // eslint-disable-next-line global-require
            require('./index');

            const set = mock.fn();
            const emit = mock.fn();
            const component = {
                $route: { query: { ppOnboarding: mode, merchantIdInPayPal: 'foreign-merchant-id' } },
                $emit: emit,
                settingsStore: { set },
            };

            override.mock.calls[0].arguments[1].methods.completeOnboarding.call(component);

            assert.equal(set.mock.callCount(), 0);
            assert.equal(emit.mock.callCount(), 0);
        });
    });
});
