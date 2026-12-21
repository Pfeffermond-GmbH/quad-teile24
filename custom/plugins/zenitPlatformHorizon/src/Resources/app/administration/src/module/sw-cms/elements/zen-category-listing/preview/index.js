import template from './sw-cms-el-preview-zen-category-listing.html.twig';
import './sw-cms-el-preview-zen-category-listing.scss';

const {Component} = Shopware;

Component.register('sw-cms-el-preview-zen-category-listing', {
    template,

    data() {
        return {
            previewImages: [
                '/zenitplatformhorizon/administration/static/img/cms/preview-small-1.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview-small-2.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview-small-3.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview-small-4.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview-small-5.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview-small-6.webp'
            ]
        }
    },

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});