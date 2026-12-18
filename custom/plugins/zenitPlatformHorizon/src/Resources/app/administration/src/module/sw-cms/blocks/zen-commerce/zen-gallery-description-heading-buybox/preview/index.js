import template from './sw-cms-preview-zen-gallery-description-heading-buybox.html.twig';
import './sw-cms-preview-zen-gallery-description-heading-buybox.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-gallery-description-heading-buybox', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
