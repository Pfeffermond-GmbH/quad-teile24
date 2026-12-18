import template from './sw-cms-el-preview-zen-text-banner.html.twig';
import './sw-cms-el-preview-zen-text-banner.scss';

const {Component} = Shopware;

Component.register('sw-cms-el-preview-zen-text-banner', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});