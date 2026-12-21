import template from './sw-cms-el-preview-zen-brand.html.twig';
import './sw-cms-el-preview-zen-brand.scss';

const {Component} = Shopware;

Component.register('sw-cms-el-preview-zen-brand', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
