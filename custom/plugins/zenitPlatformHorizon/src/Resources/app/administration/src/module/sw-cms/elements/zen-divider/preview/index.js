import template from './sw-cms-el-preview-zen-divider.html.twig';
import './sw-cms-el-preview-zen-divider.scss';

const {Component} = Shopware;

Component.register('sw-cms-el-preview-zen-divider', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
