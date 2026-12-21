import template from './zen-demo-showcase.html.twig';
import './zen-demo-showcase.scss';

const { Component } = Shopware;

/**
 * A call to action to the demo data: the text and button on one side, a stylised collage on the other.
 */
Component.register('zen-demo-showcase', {
    template,

    props: {
        title: {
            type: String,
            required: true,
        },
        text: {
            type: String,
            required: true,
        },
        buttonLabel: {
            type: String,
            required: true,
        },
        buttonVariant: {
            type: String,
            required: false,
            default: 'primary',
        },
    },

    emits: ['click'],

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },
    },
});
