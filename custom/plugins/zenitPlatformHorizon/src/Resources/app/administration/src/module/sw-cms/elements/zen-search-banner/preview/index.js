import template from './sw-cms-el-preview-zen-search-banner.html.twig';
import './sw-cms-el-preview-zen-search-banner.scss';

const {Component} = Shopware;

Component.register('sw-cms-el-preview-zen-search-banner', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});