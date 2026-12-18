import template from './sw-cms-preview-zen-layout-advanced-grid-5-7.html.twig';
import './sw-cms-preview-zen-layout-advanced-grid-5-7.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-layout-advanced-grid-5-7', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
