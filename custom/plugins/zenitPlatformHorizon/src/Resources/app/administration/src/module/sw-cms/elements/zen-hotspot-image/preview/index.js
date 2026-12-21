import template from './sw-cms-el-preview-zen-hotspot-image.html.twig';
import './sw-cms-el-preview-zen-hotspot-image.scss';

const {Component} = Shopware;

Component.register('sw-cms-el-preview-zen-hotspot-image', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
