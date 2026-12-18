import template from './sw-cms-preview-zen-layout-simple-teaser.html.twig';
import './sw-cms-preview-zen-layout-simple-teaser.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-layout-simple-teaser', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
