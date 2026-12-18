import template from './sw-cms-preview-zen-layout-simple-8-4-reversed.html.twig';
import './sw-cms-preview-zen-layout-simple-8-4-reversed.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-layout-simple-8-4-reversed', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
