import template from './sw-cms-zen-grid-block.html.twig';

import {
    PLACEHOLDER_TYPE,
    createPresetRows,
    getBlockGap,
    getSlotNames,
} from '../../zen-grid.helper';
import PRESETS from '../../zen-grid.presets';

const { Component, Mixin } = Shopware;

// toolbar (12px from the block border, 24px high), the stage keeps its own space below it
const TOOLBAR_SPACE = '36px';

/**
 * Base of the blocks with rows (zen-grid-dynamic, zen-tabs), which extend it with their "rows" and
 * "onChangeRows(rows)". The rows are only editable in an edit mode of the selected block, started by
 * its toolbar. In it, the stage shows the columns as a schematic instead of the elements.
 */
Component.register('sw-cms-zen-grid-block', {
    template,

    mixins: [
        Mixin.getByName('zen-cms-grid'),
    ],

    props: {
        block: {
            type: Object,
            required: false,
            default: null,
        },
    },

    data() {
        return {
            zenEditMode: false,
            zenShowPresets: false,
        };
    },

    computed: {
        rows() {
            return [];
        },

        // false hides the stage and its toolbar
        hasRows() {
            return true;
        },

        // a new key remounts the stage, e.g. for other rows
        rowsKey() {
            return null;
        },

        gap() {
            return getBlockGap(this.block);
        },

        isSelected() {
            const selectedBlock = Shopware.Store.get('cmsPage').selectedBlock;

            return !!this.block && selectedBlock?.id === this.block.id;
        },

        canUseToolbar() {
            return this.hasRows && this.isSelected && this.canEditStructure;
        },

        isEditable() {
            return this.canUseToolbar && this.zenEditMode;
        },

        // room for the toolbar of the edit mode, the top margin of the block already gives a part of it
        toolbarSpaceStyle() {
            if (!this.isEditable) {
                return null;
            }

            return { paddingTop: `max(0px, calc(${TOOLBAR_SPACE} - ${this.block.marginTop || '0px'}))` };
        },

        isPresetsOpen() {
            return this.canUseToolbar && this.zenShowPresets;
        },

        presets() {
            return PRESETS;
        },

        // number in the order of the storefront and the label of the element per slot of the rows
        slotInfo() {
            const registry = Shopware.Service('cmsService').getCmsElementRegistry();
            const slots = Array.from(this.block?.slots || []);

            return Object.fromEntries(getSlotNames(this.rows).map((name, index) => {
                const label = registry[slots.find(slot => slot.slot === name)?.type]?.label;

                return [name, { number: index + 1, label: label ? this.$t(label) : '' }];
            }));
        },
    },

    watch: {
        isSelected(value) {
            if (!value) {
                this.zenEditMode = false;
                this.zenShowPresets = false;
            }
        },
    },

    created() {
        if (this.block) {
            this.block.isZenHorizonBlock = true;
        }
    },

    methods: {
        onChangeRows() {},

        isNewEmptyBlock() {
            return this.block.isNew()
                && Array.from(this.block.slots || []).every(slot => slot.type === PLACEHOLDER_TYPE);
        },

        onStartEdit() {
            this.zenEditMode = true;
            this.focusToolbar();
        },

        onEndEdit() {
            this.zenEditMode = false;
            this.focusToolbar();
        },

        onOpenPresets() {
            this.zenShowPresets = true;
        },

        // the elements of the rows move to the columns of the preset in their order
        onSelectPreset(preset) {
            this.zenShowPresets = false;
            this.onChangeRows(createPresetRows(preset.rows, getSlotNames(this.rows)));
            this.focusToolbar();
        },

        onCustomPreset() {
            this.zenShowPresets = false;
            this.onStartEdit();
        },

        onCancelPresets() {
            this.zenShowPresets = false;
            this.focusToolbar();
        },

        // the toggled buttons are replaced, the keyboard focus stays in the toolbar
        focusToolbar() {
            this.$nextTick(() => {
                this.$el.querySelector('.sw-cms-zen-grid-toolbar__tool')?.focus({ preventScroll: true });
            });
        },
    },
});
