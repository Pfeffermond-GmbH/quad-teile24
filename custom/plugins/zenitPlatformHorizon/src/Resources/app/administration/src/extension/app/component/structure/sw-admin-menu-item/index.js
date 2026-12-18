import template from './sw-admin-menu-item.html.twig';
import './sw-admin-menu-item.scss';

const {Component} = Shopware;

Component.override('sw-admin-menu-item', {
    template,

    methods: {
        isThemeHorizon(path) {
            if (typeof path !== 'undefined') {
                if (path.includes("zen.theme.horizon")) return true;
            }

            return false;
        }
    }
});
