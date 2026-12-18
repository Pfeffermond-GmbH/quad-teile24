import template from './sw-cms-preview-zen-layout-simple-reversed.html.twig';
import './sw-cms-preview-zen-layout-simple-reversed.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-layout-simple-reversed', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
