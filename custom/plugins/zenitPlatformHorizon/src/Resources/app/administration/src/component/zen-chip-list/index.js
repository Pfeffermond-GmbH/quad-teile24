import template from './zen-chip-list.html.twig';
import './zen-chip-list.scss';

const { Component } = Shopware;

/**
 * A row of small chips, each one pending, active (pulsing) or done (green, with a check).
 */
Component.register('zen-chip-list', {
    template,

    props: {
        chips: {
            type: Array,
            required: true,
        },
    },
});
