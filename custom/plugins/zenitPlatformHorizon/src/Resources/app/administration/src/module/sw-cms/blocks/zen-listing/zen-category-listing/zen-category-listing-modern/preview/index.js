import template from './sw-cms-preview-zen-category-listing-modern.html.twig';
import './sw-cms-preview-zen-category-listing-modern.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-category-listing-modern', {
    template,

    data() {
        return {
            previewImages: [
                '/zenitplatformhorizon/administration/static/img/cms/preview_one_small.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview_two_small.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview_three_small.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview_four_small.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview_three_small.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview_four_small.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview_two_small.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview_one_small.webp',
            ]
        }
    },

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});