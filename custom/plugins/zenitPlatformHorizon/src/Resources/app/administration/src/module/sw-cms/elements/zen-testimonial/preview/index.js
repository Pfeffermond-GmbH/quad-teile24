import template from './sw-cms-el-preview-zen-testimonial.html.twig';
import './sw-cms-el-preview-zen-testimonial.scss';

const { Component } = Shopware;

Component.register('sw-cms-el-preview-zen-testimonial', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
