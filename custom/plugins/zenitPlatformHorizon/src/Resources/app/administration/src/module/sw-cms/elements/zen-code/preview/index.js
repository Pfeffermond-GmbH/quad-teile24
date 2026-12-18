import template from './sw-cms-el-preview-zen-code.html.twig';
import './sw-cms-el-preview-zen-code.scss';

const {Component} = Shopware;

Component.register('sw-cms-el-preview-zen-code', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
