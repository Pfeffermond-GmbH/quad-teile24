import template from './sw-cms-block-preview-zen-footer-navigation.html.twig';
import './sw-cms-block-preview-zen-footer-navigation.scss';

const {Component} = Shopware;

Component.register('sw-cms-preview-zen-footer-navigation', {
    template,

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
