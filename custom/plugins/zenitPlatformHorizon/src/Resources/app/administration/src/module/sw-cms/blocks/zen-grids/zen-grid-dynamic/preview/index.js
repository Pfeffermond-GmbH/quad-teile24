import template from './sw-cms-preview-zen-grid-dynamic.html.twig';
import './sw-cms-preview-zen-grid-dynamic.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-grid-dynamic', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
