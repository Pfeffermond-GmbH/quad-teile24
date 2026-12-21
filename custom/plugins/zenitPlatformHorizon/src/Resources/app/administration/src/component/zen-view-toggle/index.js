import template from './zen-view-toggle.html.twig';
import './zen-view-toggle.scss';

const { Component } = Shopware;

/**
 * Switches between a few views of the same content, one icon button each. The option's icon is
 * the name of a Meteor icon, or "zen-carousel" / "zen-grid" for the two icons of our own.
 */
Component.register('zen-view-toggle', {
    template,

    props: {
        value: {
            type: String,
            required: true,
        },
        options: {
            type: Array,
            required: true,
        },
        label: {
            type: String,
            required: false,
            default: '',
        },
    },

    emits: ['change'],
});