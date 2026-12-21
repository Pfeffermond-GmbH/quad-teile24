import { getSlotNames } from '../../../../../module/sw-cms/components/zen-grid/zen-grid.helper';
import { getGridRows } from '../../../../../module/sw-cms/blocks/zen-grids/zen-grid-dynamic/zen-grid-dynamic.helper';
import {
    NAV_SLOT,
    getRequiredSlotNames,
    getStructureTabs,
} from '../../../../../module/sw-cms/elements/zen-tabs/zen-tabs.helper';

// slot order of the blocks with rows, as in the storefront
const ZEN_SLOT_ORDER = {
    'zen-grid-dynamic': block => getSlotNames(getGridRows(block)),
    'zen-tabs': block => [NAV_SLOT, ...getRequiredSlotNames(getStructureTabs(block))],
};

Shopware.Component.override('sw-cms-page-form',  {
    computed: {
        slotPositions() {
            const zenSlotPositions = {
                'left-bottom-left': 350,
                'left-bottom-right': 450,
                'right-top-left': 2150,
                'right-top-right': 2250,
                'col1': 5010,
                'col2': 5020,
                'col3': 5030,
                'col4': 5040,
                'col5': 5050,
                'col6': 5060,
                'col7': 5070,
                'col8': 5080,
                'col9': 5090,
                'col10': 5100,
                'col11': 5110,
                'col12': 5120,
                'col1row1': 6100,
                'col1row2': 6150,
                'col2row1': 6200,
                'col2row2': 6250,
                'col3row1': 6300,
                'col3row2': 6350,
                'col4row1': 6400,
                'col4row2': 6450,
                'col5row1': 6500,
                'col5row2': 6550,
                'col6row1': 6600,
                'col6row2': 6650,
            };
            return {
                ...zenSlotPositions,
                ...this.$super('slotPositions'),
            };
        },
    },

    methods: {
        // @deprecated tag:v6.8.0 - remove, added because of backwards compatibility - older Shopware 6.7
        // versions sort the slots inline here, without calling sortSlots()
        createdComponent() {
            this.$super('createdComponent');

            this.page.sections?.forEach((section) => {
                section.blocks?.forEach((block) => {
                    if (ZEN_SLOT_ORDER[block.type]) {
                        this.zenSortSlots(block);
                    }
                });
            });
        },

        sortSlots(block) {
            if (!ZEN_SLOT_ORDER[block.type]) {
                this.$super('sortSlots', block);

                return;
            }

            this.zenSortSlots(block);
        },

        zenSortSlots(block) {
            const order = ZEN_SLOT_ORDER[block.type](block);
            const getIndex = (slot) => {
                const index = order.indexOf(slot.slot);

                return index < 0 ? order.length : index;
            };

            block.slots?.sort((a, b) => getIndex(a) - getIndex(b));
        },
    },
});
