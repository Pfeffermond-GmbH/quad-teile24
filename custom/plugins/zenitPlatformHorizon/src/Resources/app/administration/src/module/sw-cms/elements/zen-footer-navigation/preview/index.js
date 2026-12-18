import template from './sw-cms-el-preview-zen-footer-navigation.html.twig';
import './sw-cms-el-preview-zen-footer-navigation.scss';

const {Component} = Shopware;

Component.register('sw-cms-el-preview-zen-footer-navigation', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
