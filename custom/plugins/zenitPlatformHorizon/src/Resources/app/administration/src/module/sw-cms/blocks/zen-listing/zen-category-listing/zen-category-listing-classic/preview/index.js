import template from './sw-cms-preview-zen-category-listing-classic.html.twig';
import './sw-cms-preview-zen-category-listing-classic.scss';

const { Component } = Shopware;

Component.register('sw-cms-preview-zen-category-listing-classic', {
    template,

    data() {
        return {
            previewImages: [
                '/zenitplatformhorizon/administration/static/img/cms/preview-small-1.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview-small-2.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview-small-3.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview-small-4.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview-small-5.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview-small-6.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview-small-7.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview-small-8.webp',
            ]
        }
    },

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});