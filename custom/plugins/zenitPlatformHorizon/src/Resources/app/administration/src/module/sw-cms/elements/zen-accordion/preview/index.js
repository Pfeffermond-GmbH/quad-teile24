import template from './sw-cms-el-preview-zen-accordion.html.twig';
import './sw-cms-el-preview-zen-accordion.scss';

const {Component} = Shopware;

Component.register('sw-cms-el-preview-zen-accordion', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
