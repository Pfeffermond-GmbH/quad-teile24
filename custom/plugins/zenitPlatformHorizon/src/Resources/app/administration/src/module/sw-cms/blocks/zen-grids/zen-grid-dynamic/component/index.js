import { getSlotNames } from '../../../../components/zen-grid/zen-grid.helper';
import { ensureGridStructure, getGridRows } from '../zen-grid-dynamic.helper';

const { Component } = Shopware;

/**
 * A new and empty block starts with the presets.
 */
Component.extend('sw-cms-block-zen-grid-dynamic', 'sw-cms-zen-grid-block', {
    computed: {
        rows() {
            return getGridRows(this.block);
        },
    },

    created() {
        if (this.block) {
            this.zenShowPresets = this.isNewEmptyBlock();
        }
    },

    methods: {
        onChangeRows(rows) {
            this.applySlots(getSlotNames(rows), () => {
                ensureGridStructure(this.block).rows = rows;
            });
        },
    },
});
