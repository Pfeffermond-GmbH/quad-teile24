import template from './sw-cms-preview-zen-grid-4-8.html.twig';
import './sw-cms-preview-zen-grid-4-8.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-grid-4-8', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});