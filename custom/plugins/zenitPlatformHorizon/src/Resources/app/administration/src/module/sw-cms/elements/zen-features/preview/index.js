import template from './sw-cms-el-preview-zen-features.html.twig';
import './sw-cms-el-preview-zen-features.scss';

const {Component} = Shopware;

Component.register('sw-cms-el-preview-zen-features', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
