import template from './sw-cms-preview-zen-grid-24-24-24-24-24.html.twig';
import './sw-cms-preview-zen-grid-24-24-24-24-24.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-grid-24-24-24-24-24', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});