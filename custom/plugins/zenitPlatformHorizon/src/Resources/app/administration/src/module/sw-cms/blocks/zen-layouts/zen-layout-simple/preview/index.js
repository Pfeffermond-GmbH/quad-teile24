import template from './sw-cms-preview-zen-layout-simple.html.twig';
import './sw-cms-preview-zen-layout-simple.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-layout-simple', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
