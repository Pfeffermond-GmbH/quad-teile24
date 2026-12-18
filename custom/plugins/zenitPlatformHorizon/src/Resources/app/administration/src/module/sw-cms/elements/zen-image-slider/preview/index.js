import template from './sw-cms-el-preview-zen-image-slider.html.twig';
import './sw-cms-el-preview-zen-image-slider.scss';

const { Component } = Shopware;

Component.register('sw-cms-el-preview-zen-image-slider', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
