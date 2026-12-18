import template from './sw-cms-preview-zen-layout-advanced-grid-5-7-reversed.html.twig';
import './sw-cms-preview-zen-layout-advanced-grid-5-7-reversed.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-layout-advanced-grid-5-7-reversed', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
