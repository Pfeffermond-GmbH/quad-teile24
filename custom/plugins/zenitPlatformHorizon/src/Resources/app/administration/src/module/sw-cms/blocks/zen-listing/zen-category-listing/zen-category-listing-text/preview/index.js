import template from './sw-cms-preview-zen-category-listing-text.html.twig';
import './sw-cms-preview-zen-category-listing-text.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-category-listing-text', {
    template,

    data() {
    },

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});