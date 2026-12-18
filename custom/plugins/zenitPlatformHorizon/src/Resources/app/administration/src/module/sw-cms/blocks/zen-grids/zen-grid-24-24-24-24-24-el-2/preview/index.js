import template from './sw-cms-preview-zen-grid-24-24-24-24-24-el-2.html.twig';
import './sw-cms-preview-zen-grid-24-24-24-24-24-el-2.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-grid-24-24-24-24-24-el-2', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
