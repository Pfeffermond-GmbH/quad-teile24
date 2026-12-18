import template from './sw-cms-el-preview-zen-teaser.html.twig';
import './sw-cms-el-preview-zen-teaser.scss';

const {Component} = Shopware;

Component.register('sw-cms-el-preview-zen-teaser', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});