import template from './sw-cms-zen-shadow-settings.html.twig';
import './sw-cms-zen-shadow-settings.scss';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

const { Component, Mixin } = Shopware;
const registry = Component.getComponentRegistry();

const SHADOWS = ['sm', 'md', 'lg', 'smooth-sm', 'smooth-md', 'smooth-lg', 'long'];

// prevent registering the component multiple times if multiple zenit themes are installed
if (!registry.has('sw-cms-zen-shadow-settings')) {
    Shopware.Locale.extend('de-DE', deDE);
    Shopware.Locale.extend('en-GB', enGB);

    /**
     * Select for the shadow (`shadow`) of a cms element config. The storefront
     * renders the value as `cms-element-shadow-<value>` utility class.
     */
    Component.register('sw-cms-zen-shadow-settings', {
        template,

        emits: ['element-update'],

        props: {
            element: {
                type: Object,
                required: true,
            },
        },

        computed: {
            shadowOptions() {
                return [
                    { value: 'none', label: this.$t('zen-cms.component.shadowSettings.options.none') },
                    ...SHADOWS.map((shadow) => ({
                        value: shadow,
                        label: this.$t(`zen-cms.component.shadowSettings.options.${shadow}`),
                    })),
                ];
            },
        },

        methods: {
            onChange() {
                this.$emit('element-update', this.element);
            },
        },
    });

    /**
     * Provides `shadowClass` for the admin preview of a cms element with a `shadow` config.
     */
    Mixin.register('zen-cms-shadow', {
        computed: {
            shadowClass() {
                const shadow = this.element?.config?.shadow?.value;

                return shadow && shadow !== 'none' ? `sw-cms-zen-shadow--${shadow}` : null;
            },
        },
    });
}
