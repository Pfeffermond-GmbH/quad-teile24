import template from './sw-cms-preview-zen-grid-3-9.html.twig';
import './sw-cms-preview-zen-grid-3-9.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-grid-3-9', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});