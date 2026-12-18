import template from './sw-cms-preview-zen-layout-simple-4-8-reversed.html.twig';
import './sw-cms-preview-zen-layout-simple-4-8-reversed.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-layout-simple-4-8-reversed', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
