import template from './zen-progress-bar.html.twig';
import './zen-progress-bar.scss';

const { Component } = Shopware;

/**
 * A progress bar with percentage above it.
 */
Component.register('zen-progress-bar', {
    template,

    props: {
        // 0 to 100
        percent: {
            type: Number,
            required: true,
        },
        status: {
            type: String,
            required: false,
            default: '',
        },
    },
});
