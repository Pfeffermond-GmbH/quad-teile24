import template from './sw-cms-preview-zen-grid-9-3.html.twig';
import './sw-cms-preview-zen-grid-9-3.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-grid-9-3', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});