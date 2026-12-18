import template from './sw-cms-preview-zen-layout-simple-8-4.html.twig';
import './sw-cms-preview-zen-layout-simple-8-4.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-layout-simple-8-4', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
