import template from './zen-update-button.html.twig';

const { Component } = Shopware;

/**
 * The hint in the smart bar that a newer version of the theme is available.
 */
Component.register('zen-update-button', {
    template,

    props: {
        plugin: {
            type: Object,
            required: true,
        },
    },

    methods: {
        openExtensions() {
            this.$router.push({ name: 'sw.extension.my-extensions.listing.theme' });
        },
    },
});
