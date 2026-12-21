import template from './sw-cms-el-config-product-slider.html.twig';
import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

const { Component } = Shopware;
const registry = Component.getComponentRegistry();

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

// make the new config key part of the element's default config, so initElementConfig()
// initializes it on new elements and on existing elements when their config is loaded
const productSliderElement = Shopware.Service('cmsService').getCmsElementRegistry()['product-slider'];

if (productSliderElement) {
    productSliderElement.defaultConfig.sliderStyle = {
        source: 'static',
        value: 'inherit',
    };
}

// prevent register override multiple times if multiple zenit themes are installed
if (!registry.has('zen-cms-el-config-product-slider-style-override')) {
    Component.register('zen-cms-el-config-product-slider-style-override', {});

    Component.override('sw-cms-el-config-product-slider', {
        template,

        computed: {
            zenSliderStyleOptions() {
                return [
                    {
                        id: 1,
                        value: 'inherit',
                        label: this.$t('zen-theme-horizon.sw-cms.elements.productSlider.config.sliderStyle.options.inherit'),
                    },
                    {
                        id: 2,
                        value: 'default',
                        label: this.$t('zen-theme-horizon.sw-cms.elements.productSlider.config.sliderStyle.options.default'),
                    },
                    {
                        id: 3,
                        value: 'expanded',
                        label: this.$t('zen-theme-horizon.sw-cms.elements.productSlider.config.sliderStyle.options.expanded'),
                    },
                ];
            },
        },
    });
}
