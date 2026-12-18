import template from './sw-cms-preview-zen-teaser-grid-4-4-4.html.twig';
import './sw-cms-preview-zen-teaser-grid-4-4-4.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-teaser-grid-4-4-4', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});