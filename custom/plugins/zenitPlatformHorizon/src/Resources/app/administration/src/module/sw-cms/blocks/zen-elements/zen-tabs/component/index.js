import template from './sw-cms-block-zen-tabs.html.twig';
import './sw-cms-block-zen-tabs.scss';

import {
    NAV_SLOT,
    ensureStructure,
    getRequiredSlotNames,
    getStructureTabs,
} from '../../../../elements/zen-tabs/zen-tabs.helper';

const { Component } = Shopware;

/**
 * The rows of the active tab are edited on the stage like in zen-grid-dynamic.
 */
Component.extend('sw-cms-block-zen-tabs', 'sw-cms-zen-grid-block', {
    template,

    computed: {
        tabs() {
            return getStructureTabs(this.block);
        },

        activeTab() {
            const activeTabId = this.block ? Shopware.Store.get('zenTabs').activeTabs[this.block.id] : null;

            return this.tabs.find(tab => tab.id === activeTabId) || this.tabs[0] || null;
        },

        rows() {
            return this.activeTab?.rows || [];
        },

        hasRows() {
            return !!this.activeTab;
        },

        rowsKey() {
            return this.activeTab?.id ?? null;
        },

        fixedSlotNames() {
            return [NAV_SLOT];
        },
    },

    methods: {
        onChangeRows(rows) {
            const tabs = Shopware.Utils.object.cloneDeep(this.tabs);
            const index = tabs.findIndex(tab => tab.id === this.activeTab?.id);

            if (index < 0) {
                return;
            }

            tabs[index].rows = rows;

            this.applySlots(getRequiredSlotNames(tabs), () => {
                ensureStructure(this.block).tabs = tabs;
            });
        },
    },
});
