import template from './zen-theme-settings-icon.html.twig';
import './zen-theme-settings-icon.scss';

const { Component } = Shopware;

Component.register('zen-theme-horizon-settings-icon', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});