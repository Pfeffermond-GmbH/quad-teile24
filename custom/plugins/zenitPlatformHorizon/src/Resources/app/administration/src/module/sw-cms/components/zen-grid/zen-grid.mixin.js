import { PLACEHOLDER_TYPE, isLayoutEditor, isSystemDefaultLanguage } from './zen-grid.helper';

/**
 * Slots of the blocks with rows (zen-grid-dynamic, zen-tabs). The component provides "block" and
 * optionally "fixedSlotNames". applySlots() is the only place that adds or removes their slots.
 */
Shopware.Mixin.register('zen-cms-grid', {
    inject: ['repositoryFactory'],

    data() {
        return {
            zenPendingRemoval: null,
        };
    },

    computed: {
        isLayoutEditor() {
            return isLayoutEditor(this.$route);
        },

        canEditStructure() {
            return this.isLayoutEditor && isSystemDefaultLanguage();
        },

        fixedSlotNames() {
            return [];
        },

        zenSlotRepository() {
            return this.repositoryFactory.create('cms_slot');
        },
    },

    methods: {
        /**
         * Leaves exactly one slot per name of "requiredNames" (besides the fixed slots) and writes the
         * structure via "writeStructure". Removing slots with an element needs a confirmation.
         */
        applySlots(requiredNames, writeStructure) {
            const block = this.block;

            if (!this.canEditStructure || !block?.slots) {
                return;
            }

            const obsolete = Array.from(block.slots).filter((slot) => {
                return !this.fixedSlotNames.includes(slot.slot) && !requiredNames.includes(slot.slot);
            });
            const filledCount = obsolete.filter(slot => slot.type !== PLACEHOLDER_TYPE).length;

            const run = () => {
                writeStructure();

                obsolete.forEach(slot => block.slots.remove(slot.id));

                requiredNames
                    .filter(name => !Array.from(block.slots).some(slot => slot.slot === name))
                    .forEach(name => block.slots.add(this.createPlaceholderSlot(name)));
            };

            if (!filledCount) {
                run();

                return;
            }

            this.zenPendingRemoval = {
                message: this.$tc('sw-cms.zenGrid.confirm.message', filledCount, { count: filledCount }),
                run,
            };
        },

        createPlaceholderSlot(name) {
            const slot = this.zenSlotRepository.create();

            slot.blockId = this.block.id;
            slot.slot = name;
            slot.type = PLACEHOLDER_TYPE;
            slot.config = {};

            return slot;
        },

        onConfirmSlotRemoval() {
            const pending = this.zenPendingRemoval;

            this.zenPendingRemoval = null;

            if (pending) {
                pending.run();
            }
        },

        onCancelSlotRemoval() {
            this.zenPendingRemoval = null;
        },
    },
});
