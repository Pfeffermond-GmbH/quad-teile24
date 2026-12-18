import template from './sw-cms-preview-zen-layout-simple-4-8.html.twig';
import './sw-cms-preview-zen-layout-simple-4-8.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-layout-simple-4-8', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
