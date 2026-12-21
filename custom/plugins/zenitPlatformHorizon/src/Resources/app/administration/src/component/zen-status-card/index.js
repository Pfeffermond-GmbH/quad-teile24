import template from './zen-status-card.html.twig';
import './zen-status-card.scss';

const { Component } = Shopware;

/**
 * The card for a step that works on something: a large picture, a label, a title and a text, the
 * rest goes in the default slot. All variants have the same size, so the picture stays where it is
 * from one step to the next.
 *
 * - "progress": the picture pulses and shimmers, work is going on
 * - "stack": the picture lies on two loose sheets, something is about to be chosen; the picture can be
 *   scrolled by hand
 * - "done": the picture has a green check on its lower edge
 */
Component.register('zen-status-card', {
    template,

    props: {
        variant: {
            type: String,
            required: false,
            default: 'progress',
            validator: (value) => ['progress', 'stack', 'done'].includes(value),
        },
        image: {
            type: String,
            required: true,
        },
        imageAlt: {
            type: String,
            required: false,
            default: '',
        },
        label: {
            type: String,
            required: false,
            default: '',
        },
        title: {
            type: String,
            required: false,
            default: '',
        },
        text: {
            type: String,
            required: false,
            default: '',
        },
        wide: {
            type: Boolean,
            required: false,
            default: false,
        },
    },
});
