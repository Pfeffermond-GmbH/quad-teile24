import template from './sw-cms-zen-grid-toolbar.html.twig';
import './sw-cms-zen-grid-toolbar.scss';

const { Component } = Shopware;

/**
 * Starts and ends the edit mode of the rows of a selected block (zen-grid-dynamic, zen-tabs) and
 * opens their presets. Without the edit mode, it sits on the top border of the block.
 */
Component.register('sw-cms-zen-grid-toolbar', {
    template,

    emits: ['edit', 'done', 'presets'],

    props: {
        editing: {
            type: Boolean,
            required: false,
            default: false,
        },
    },
});
