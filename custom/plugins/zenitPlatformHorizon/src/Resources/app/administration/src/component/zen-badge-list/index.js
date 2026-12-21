import template from './zen-badge-list.html.twig';
import './zen-badge-list.scss';

const { Component } = Shopware;

/**
 * Small pills in the lower right corner of the parent, which has to be positioned. Each badge
 * brings its own colours as a style.
 */
Component.register('zen-badge-list', {
    template,

    props: {
        badges: {
            type: Array,
            required: true,
        },
        placement: {
            type: String,
            required: false,
            default: 'tile',
            validator: (value) => ['tile', 'stage'].includes(value),
        },
    },
});
