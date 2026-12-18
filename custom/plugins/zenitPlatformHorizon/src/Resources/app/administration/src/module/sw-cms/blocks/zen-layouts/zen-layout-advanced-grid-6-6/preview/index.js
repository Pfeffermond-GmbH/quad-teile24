import template from './sw-cms-preview-zen-layout-advanced-grid-6-6.html.twig';
import './sw-cms-preview-zen-layout-advanced-grid-6-6.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-layout-advanced-grid-6-6', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
