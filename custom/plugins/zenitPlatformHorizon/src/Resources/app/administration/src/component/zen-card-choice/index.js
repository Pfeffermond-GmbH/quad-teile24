import template from './zen-card-choice.html.twig';
import './zen-card-choice.scss';

const { Component } = Shopware;

Component.register('zen-card-choice', {
    template,

    props: {
        title: {
            type: String,
            required: true,
        },
        text: {
            type: String,
            required: false,
            default: '',
        },
        external: {
            type: Boolean,
            required: false,
            default: false,
        },
        horizontal: {
            type: Boolean,
            required: false,
            default: false,
        },
        // a chosen card, when the cards are options
        selected: {
            type: Boolean,
            required: false,
            default: false,
        },
    },

    emits: ['click'],
});