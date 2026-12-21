import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

const { Component } = Shopware;
const registry = Component.getComponentRegistry();

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

// prevent register override multiple times if multiple zenit themes are installed
if (!registry.has('zen-cms-el-config-product-listing-box-layout-override')) {
    Component.register('zen-cms-el-config-product-listing-box-layout-override', {});

    Component.override('sw-cms-el-config-product-listing', {
        computed: {
            boxLayoutOptions() {
                return [
                    ...this.$super('boxLayoutOptions'),
                    {
                        id: 4,
                        value: 'list',
                        label: this.$t('zen-theme-horizon.sw-cms.elements.productListing.config.boxLayout.options.list'),
                    },
                ];
            },
        },
    });
}
