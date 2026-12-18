import template from './sw-cms-el-preview-zen-category-navigation.html.twig';
import './sw-cms-el-preview-zen-category-navigation.scss';

const {Component} = Shopware;

Component.register('sw-cms-el-preview-zen-category-navigation', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
