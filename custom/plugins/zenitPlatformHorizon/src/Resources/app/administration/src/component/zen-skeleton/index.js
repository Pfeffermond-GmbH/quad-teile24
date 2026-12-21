import template from './zen-skeleton.html.twig';
import './zen-skeleton.scss';

const { Component } = Shopware;

/**
 * A shimmering placeholder block for content that is still loading. Size it with the props,
 * lay several of them out with the surrounding markup.
 */
Component.register('zen-skeleton', {
    template,

    props: {
        width: {
            type: String,
            required: false,
            default: '',
        },
        height: {
            type: String,
            required: false,
            default: '14px',
        },
        radius: {
            type: String,
            required: false,
            default: '6px',
        },
        // a still placeholder without the shimmer
        still: {
            type: Boolean,
            required: false,
            default: false,
        },
    },

    computed: {
        skeletonStyle() {
            return {
                width: this.width || null,
                height: this.height,
                borderRadius: this.radius,
            };
        },
    },
});