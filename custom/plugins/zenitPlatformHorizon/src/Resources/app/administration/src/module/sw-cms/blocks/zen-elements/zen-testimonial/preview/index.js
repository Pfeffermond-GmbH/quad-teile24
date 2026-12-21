import template from './sw-cms-preview-zen-testimonial.html.twig';
import './sw-cms-preview-zen-testimonial.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-testimonial', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
