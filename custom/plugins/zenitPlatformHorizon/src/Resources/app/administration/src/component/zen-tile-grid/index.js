import template from './zen-tile-grid.html.twig';
import './zen-tile-grid.scss';

const { Component } = Shopware;

//A grid of selectable tiles with a caption below each
Component.register('zen-tile-grid', {
    template,

    props: {
        items: {
            type: Array,
            required: true,
        },
        activeIndex: {
            type: Number,
            required: false,
            default: -1,
        },
        itemKey: {
            type: String,
            required: false,
            default: 'name',
        },
        itemLabel: {
            type: String,
            required: false,
            default: 'label',
        },
        label: {
            type: String,
            required: false,
            default: '',
        },
    },

    emits: ['select', 'confirm'],
});