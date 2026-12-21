import template from './sw-cms-preview-zen-tabs.html.twig';
import './sw-cms-preview-zen-tabs.scss';

const {Component} = Shopware;

Component.register('sw-cms-preview-zen-tabs', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
