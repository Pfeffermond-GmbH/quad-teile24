import template from './sw-cms-preview-zen-grid-3-3-3-3.html.twig';
import './sw-cms-preview-zen-grid-3-3-3-3.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-grid-3-3-3-3', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});