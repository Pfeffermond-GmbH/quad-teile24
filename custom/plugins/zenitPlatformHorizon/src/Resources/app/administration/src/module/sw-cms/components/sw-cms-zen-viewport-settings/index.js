import template from './sw-cms-zen-viewport-settings.html.twig';
import './sw-cms-zen-viewport-settings.scss';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

const { Component } = Shopware;
const registry = Component.getComponentRegistry();

const VIEWPORTS = [
    { key: 'XS', icon: 'regular-mobile', range: '< 576 px' },
    { key: 'SM', icon: 'regular-mobile', range: '≥ 576 px' },
    { key: 'MD', icon: 'regular-tablet', range: '≥ 768 px' },
    { key: 'LG', icon: 'regular-laptop', range: '≥ 992 px' },
    { key: 'XL', icon: 'regular-desktop', range: '≥ 1200 px' },
    { key: 'XXL', icon: 'regular-desktop', range: '≥ 1400 px' },
];

// prevent registering the component multiple times if multiple zenit themes are installed
if (!registry.has('sw-cms-zen-viewport-settings')) {
    Shopware.Locale.extend('de-DE', deDE);
    Shopware.Locale.extend('en-GB', enGB);

    /**
     * One card per viewport with the amount of items (`items<VIEWPORT>`) and
     * the slider switch (`slider<VIEWPORT>`) of a cms element config.
     */
    Component.register('sw-cms-zen-viewport-settings', {
        template,

        emits: ['element-update'],

        props: {
            element: {
                type: Object,
                required: true,
            },
        },

        computed: {
            viewports() {
                return VIEWPORTS;
            },
        },

        methods: {
            onChange() {
                this.$emit('element-update', this.element);
            },
        },
    });
}
