import template from './sw-cms-el-preview-zen-before-after.html.twig';
import './sw-cms-el-preview-zen-before-after.scss';

const {Component} = Shopware;

Component.register('sw-cms-el-preview-zen-before-after', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
