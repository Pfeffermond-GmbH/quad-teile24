import template from './sw-cms-preview-zen-grid-12.html.twig';
import './sw-cms-preview-zen-grid-12.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-grid-12', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});