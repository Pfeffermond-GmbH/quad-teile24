/* eslint-env node */

const assert = require('node:assert/strict');
const { beforeEach, describe, it, mock } = require('node:test');

const securityFix = 'GHSA-297q-7w28-fxwf';

describe('PayPal resource id security override', () => {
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

    function payPalResourceIds(transaction) {
        return override.mock.calls.map((call) => call.arguments[1].computed.payPalResourceId.call({ transaction }));
    }

    it('does not register the overrides when the security fix is inactive', () => {
        // eslint-disable-next-line global-require
        require('./index');

        assert.deepEqual(isActive.mock.calls[0].arguments, [securityFix]);
        assert.equal(override.mock.callCount(), 0);
    });

    it('registers the overrides after the ones of SwagPayPal when the security fix is active', () => {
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
                    'sw-order-detail-details',
                    Number.MAX_SAFE_INTEGER,
                ],
                [
                    'sw-order-user-card',
                    Number.MAX_SAFE_INTEGER,
                ],
            ],
        );
    });

    it('keeps valid PayPal resource ids', () => {
        active = true;

        // eslint-disable-next-line global-require
        require('./index');

        assert.deepEqual(payPalResourceIds({ customFields: { swag_paypal_resource_id: '5O190127TN364715T' } }), [
            '5O190127TN364715T',
            '5O190127TN364715T',
        ]);
    });

    [
        'x" onmouseover="alert(1)',
        '"><img src=x onerror=alert(1)>',
        '../../../logout',
        'A'.repeat(65),
        '',
        123,
        { id: '5O190127TN364715T' },
        null,
        undefined,
    ].forEach((resourceId) => {
        it(`drops the invalid resource id ${JSON.stringify(resourceId)}`, () => {
            active = true;

            // eslint-disable-next-line global-require
            require('./index');

            assert.deepEqual(payPalResourceIds({ customFields: { swag_paypal_resource_id: resourceId } }), [
                null,
                null,
            ]);
        });
    });

    it('drops the resource id without a transaction', () => {
        active = true;

        // eslint-disable-next-line global-require
        require('./index');

        assert.deepEqual(payPalResourceIds(undefined), [
            null,
            null,
        ]);
    });
});
