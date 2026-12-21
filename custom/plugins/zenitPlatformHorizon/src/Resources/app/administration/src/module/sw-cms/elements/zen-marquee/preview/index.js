import template from './sw-cms-el-preview-zen-marquee.html.twig';
import './sw-cms-el-preview-zen-marquee.scss';

const { Component } = Shopware;

Component.register('sw-cms-el-preview-zen-marquee', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
