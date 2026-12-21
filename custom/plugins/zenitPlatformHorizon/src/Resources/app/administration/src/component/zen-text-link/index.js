import template from './zen-text-link.html.twig';
import './zen-text-link.scss';

const { Component } = Shopware;

/**
 * The secondary action next to a button: an inline link that is a real button.
 */
Component.register('zen-text-link', {
    template,

    props: {
        disabled: {
            type: Boolean,
            required: false,
            default: false,
        },
    },

    emits: ['click'],
});