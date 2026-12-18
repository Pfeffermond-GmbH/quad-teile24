/**
 * @package checkout
 */
if (Shopware.Service('swagSecurityState').isActive('GHSA-9h6w-p6cr-fqx4')) {
    Shopware.Component.override(
        'swag-paypal-onboarding-button',
        {
            methods: {
                completeOnboarding() {
                    // The credentials fetched from PayPal already contain the merchant ID,
                    // the one of the return URL can be crafted by anyone
                },
            },
        },
        Number.MAX_SAFE_INTEGER,
    );
}
