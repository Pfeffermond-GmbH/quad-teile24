import template from './sw-cms-sidebar-nav-element.html.twig';

const { Component } = Shopware;

Component.override('sw-cms-sidebar-nav-element', {
    template,

    props: {
        subtitle: {
            type: String,
            default: '',
        },
    },
});
