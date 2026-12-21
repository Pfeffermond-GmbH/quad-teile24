import template from './sw-media-list-selection-v2.html.twig';
const { Component } = Shopware;

Component.override('sw-media-list-selection-v2', {
    template,

    emits: ['item-replace', 'item-duplicate'],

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

    methods: {
        replaceItem(mediaItem, index) {
            this.$emit('item-replace', mediaItem, index);
        },

        duplicateItem(mediaItem, index) {
            this.$emit('item-duplicate', mediaItem, index);
        },
    }
});