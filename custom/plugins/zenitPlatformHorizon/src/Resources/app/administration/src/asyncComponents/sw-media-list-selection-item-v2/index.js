import template from './sw-media-list-selection-item-v2.html.twig';

const { Component } = Shopware;

Component.override('sw-media-list-selection-item-v2', {
    template,

    props: {
        replaceable: {
            type: Boolean,
            default: false
        },

        duplicatable: {
            type: Boolean,
            default: false
        }
    },

    emits: ['item-replace', 'item-duplicate']
});