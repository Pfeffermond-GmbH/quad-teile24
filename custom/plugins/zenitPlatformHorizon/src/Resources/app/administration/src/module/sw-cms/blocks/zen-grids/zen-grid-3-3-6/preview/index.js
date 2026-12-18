import template from './sw-cms-preview-zen-grid-3-3-6.html.twig';
import './sw-cms-preview-zen-grid-3-3-6.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-grid-3-3-6', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});