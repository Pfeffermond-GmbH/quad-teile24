import template from './sw-cms-preview-zen-layout-advanced-grid-6-6-reversed.html.twig';
import './sw-cms-preview-zen-layout-advanced-grid-6-6-reversed.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-layout-advanced-grid-6-6-reversed', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
