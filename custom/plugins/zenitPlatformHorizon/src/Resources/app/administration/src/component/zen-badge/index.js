import template from './zen-badge.html.twig';
import './zen-badge.scss';

const { Component } = Shopware;

/**
 * A small pill. "soft" is the quiet grey one, "solid" is the dark one, whose colours can be
 * overridden with a style attribute.
 */
Component.register('zen-badge', {
    template,

    props: {
        variant: {
            type: String,
            required: false,
            default: 'soft',
            validator: (value) => ['soft', 'solid'].includes(value),
        },
    },
});