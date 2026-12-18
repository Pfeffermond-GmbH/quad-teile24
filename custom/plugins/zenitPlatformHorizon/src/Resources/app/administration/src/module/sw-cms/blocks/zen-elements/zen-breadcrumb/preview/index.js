import template from './sw-cms-preview-zen-breadcrumb.html.twig';
import './sw-cms-preview-zen-breadcrumb.scss';

const {Component} = Shopware;

Component.register('sw-cms-preview-zen-breadcrumb', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
