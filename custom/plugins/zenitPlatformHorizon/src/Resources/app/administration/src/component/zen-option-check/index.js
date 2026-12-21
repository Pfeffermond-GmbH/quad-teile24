import template from './zen-option-check.html.twig';
import './zen-option-check.scss';

const { Component } = Shopware;

/**
 * A selectable option with a checkbox: title, optional description and an optional count. The
 * "card" variant has a border of its own, the "row" variant is a flat line that is tinted when
 * selected.
 */
Component.register('zen-option-check', {
    template,

    props: {
        checked: {
            type: Boolean,
            required: false,
            default: false,
        },
        disabled: {
            type: Boolean,
            required: false,
            default: false,
        },
        title: {
            type: String,
            required: true,
        },
        description: {
            type: String,
            required: false,
            default: '',
        },
        count: {
            type: [String, Number],
            required: false,
            default: null,
        },
        variant: {
            type: String,
            required: false,
            default: 'card',
            validator: (value) => ['card', 'row'].includes(value),
        },
    },

    emits: ['change'],
});
