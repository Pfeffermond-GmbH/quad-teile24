import template from './sw-cms-preview-zen-grid-7-5.html.twig';
import './sw-cms-preview-zen-grid-7-5.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-grid-7-5', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});