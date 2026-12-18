import template from './sw-cms-el-preview-zen-grid-placeholder.html.twig';
import './sw-cms-el-preview-zen-grid-placeholder.scss';

const {Component} = Shopware;

Component.register('sw-cms-el-preview-zen-grid-placeholder', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
