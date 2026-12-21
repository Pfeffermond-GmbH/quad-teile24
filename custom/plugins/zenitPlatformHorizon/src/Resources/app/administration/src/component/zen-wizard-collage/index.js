import template from './zen-wizard-collage.html.twig';
import './zen-wizard-collage.scss';

const { Component } = Shopware;

/**
 * Stylized collage of the setup wizard
 */
Component.register('zen-wizard-collage', {
    template,

    props: {
        // only the product, palette and typography: no header, no logo, lower
        minimal: {
            type: Boolean,
            required: false,
            default: false,
        },
    },

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
