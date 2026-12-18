import template from './sw-cms-preview-zen-layout-simple-teaser-reversed.html.twig';
import './sw-cms-preview-zen-layout-simple-teaser-reversed.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-layout-simple-teaser-reversed', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
