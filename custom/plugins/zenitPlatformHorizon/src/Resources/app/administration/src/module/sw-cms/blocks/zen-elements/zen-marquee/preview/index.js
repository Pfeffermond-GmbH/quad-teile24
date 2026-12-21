import template from './sw-cms-preview-zen-marquee.html.twig';
import './sw-cms-preview-zen-marquee.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-marquee', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
