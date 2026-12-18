import template from './sw-cms-preview-zen-gallery-description-buybox.html.twig';
import './sw-cms-preview-zen-gallery-description-buybox.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-gallery-description-buybox', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
