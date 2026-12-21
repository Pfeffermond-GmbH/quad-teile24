import template from './sw-cms-zen-grid-presets.html.twig';
import './sw-cms-zen-grid-presets.scss';

import { getWidth, isNestedColumn } from '../../zen-grid.helper';

const { Component } = Shopware;

/**
 * Selection of a structure for the rows. Every preset is shown as a sketch of its desktop widths,
 * the chosen one is emitted as "select", the first entry "custom" keeps the current rows.
 */
Component.register('sw-cms-zen-grid-presets', {
    template,

    emits: ['select', 'custom', 'cancel'],

    props: {
        // { name, label, rows } with rows like the stage, without ids
        presets: {
            type: Array,
            required: true,
        },
    },

    data() {
        return {
            titleId: `sw-cms-zen-grid-presets-${Shopware.Utils.createId()}`,
        };
    },

    mounted() {
        this.$el.querySelector('.sw-cms-zen-grid-presets__preset')?.focus({ preventScroll: true });
    },

    methods: {
        isNestedColumn(column) {
            return isNestedColumn(column);
        },

        getColumnStyle(column) {
            const basis = `calc((100% + var(--zen-grid-presets-gap)) * ${getWidth(column, 'desktop') / 12} - var(--zen-grid-presets-gap))`;

            return { flexBasis: basis, maxWidth: basis };
        },
    },
});
