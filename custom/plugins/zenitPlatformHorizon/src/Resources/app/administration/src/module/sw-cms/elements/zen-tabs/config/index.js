import template from './sw-cms-el-config-zen-tabs.html.twig';
import './sw-cms-el-config-zen-tabs.scss';

import { createRow, createShortId, findBlock } from '../../../components/zen-grid/zen-grid.helper';
import {
    MAX_TABS,
    NAV_SLOT,
    ensureStructure,
    getRequiredSlotNames,
    getStructureSettings,
    getStructureTabs,
} from '../zen-tabs.helper';

const { Component, Mixin } = Shopware;

Component.register('sw-cms-el-config-zen-tabs', {
    template,

    emits: ['element-update'],

    mixins: [
        Mixin.getByName('cms-element'),
        Mixin.getByName('zen-cms-grid'),
    ],

    data() {
        return {
            activeTabItem: null,

            // ui state only, the id of the open tab entry
            openTabId: null,
        };
    },

    computed: {
        tabItems() {
            return [
                { label: this.$t('sw-cms.elements.zenTabs.config.tab.content'), name: 'content' },
                { label: this.$t('sw-cms.elements.zenTabs.config.tab.basicSettings'), name: 'basicSettings' },
            ];
        },

        defaultTabItem() {
            return this.tabItems[0].name;
        },

        block() {
            return findBlock(this.element.blockId);
        },

        tabs() {
            return getStructureTabs(this.block);
        },

        fixedSlotNames() {
            return [NAV_SLOT];
        },

        settings() {
            return getStructureSettings(this.block);
        },

        maxTabs() {
            return MAX_TABS;
        },

        tabStyleOptions() {
            return [
                { value: 'underline', label: this.$t('sw-cms.elements.zenTabs.config.options.styleUnderline') },
                { value: 'pills', label: this.$t('sw-cms.elements.zenTabs.config.options.stylePills') },
            ];
        },

        tabAlignOptions() {
            return [
                { value: 'flex-start', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignLeft') },
                { value: 'center', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignCenter') },
                { value: 'flex-end', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignRight') },
            ];
        },
    },

    created() {
        this.createdComponent();
    },

    mounted() {
        this.activeTabItem = this.defaultTabItem;
    },

    methods: {
        createdComponent() {
            this.initElementConfig('zen-tabs');

            const texts = this.element.config.tabTexts.value;

            if (!texts || typeof texts !== 'object' || Array.isArray(texts)) {
                this.element.config.tabTexts.value = {};
            }
        },

        setActiveTabItem(item) {
            this.$emit('new-item-active', item);
            this.activeTabItem = item;
        },

        emitUpdate() {
            this.$emit('element-update', this.element);
        },

        // ---- settings ----

        onChangeSetting(field, value) {
            if (!this.canEditStructure || !this.block) {
                return;
            }

            ensureStructure(this.block).settings[field] = value;

            this.emitUpdate();
        },

        // ---- texts ----

        getTexts(tab) {
            const texts = this.element.config.tabTexts.value;

            if (!texts[tab.id]) {
                texts[tab.id] = { title: '' };
            }

            return texts[tab.id];
        },

        getTitle(tab) {
            return this.element.config.tabTexts.value[tab.id]?.title || '';
        },

        onChangeTitle(tab, value) {
            this.getTexts(tab).title = value;

            this.emitUpdate();
        },

        // ---- structure and slots ----

        applyStructure(nextTabs) {
            this.applySlots(getRequiredSlotNames(nextTabs), () => {
                ensureStructure(this.block).tabs = nextTabs;

                // texts of removed tabs, only in the current language
                const texts = this.element.config.tabTexts.value;
                Object.keys(texts)
                    .filter(tabId => !nextTabs.some(tab => tab.id === tabId))
                    .forEach(tabId => delete texts[tabId]);

                this.emitUpdate();
            });
        },

        cloneTabs() {
            return Shopware.Utils.object.cloneDeep(this.tabs);
        },

        // ---- tabs ----

        isTabOpen(tab) {
            return this.openTabId === tab.id;
        },

        onToggleTab(tab) {
            this.openTabId = this.isTabOpen(tab) ? null : tab.id;
        },

        onAddTab() {
            if (this.tabs.length >= MAX_TABS) {
                return;
            }

            const tab = {
                id: createShortId(),
                rows: [createRow()],
            };
            const tabs = this.cloneTabs();

            tabs.push(tab);
            this.applyStructure(tabs);

            this.openTabId = tab.id;

            Shopware.Store.get('zenTabs').setActiveTab(this.element.blockId, tab.id);
        },

        onRemoveTab(index) {
            const tabs = this.cloneTabs();

            tabs.splice(index, 1);
            this.applyStructure(tabs);
        },

        onMoveTab(index, offset) {
            const target = index + offset;

            if (target < 0 || target > this.tabs.length - 1) {
                return;
            }

            const tabs = this.cloneTabs();

            tabs.splice(target, 0, tabs.splice(index, 1)[0]);
            this.applyStructure(tabs);
        },
    },
});
