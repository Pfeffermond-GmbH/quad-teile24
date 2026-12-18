/**
 * @package checkout
 */
if (Shopware.Service('swagSecurityState').isActive('GHSA-297q-7w28-fxwf')) {
    const resourceIdPattern = /^[A-Za-z0-9-]{1,64}$/;

    [
        'sw-order-detail-details',
        'sw-order-user-card',
    ].forEach((componentName) => {
        Shopware.Component.override(
            componentName,
            {
                computed: {
                    payPalResourceId() {
                        const resourceId = this.transaction?.customFields?.swag_paypal_resource_id;

                        return typeof resourceId === 'string' && resourceIdPattern.test(resourceId) ? resourceId : null;
                    },
                },
            },
            Number.MAX_SAFE_INTEGER,
        );
    });
}
