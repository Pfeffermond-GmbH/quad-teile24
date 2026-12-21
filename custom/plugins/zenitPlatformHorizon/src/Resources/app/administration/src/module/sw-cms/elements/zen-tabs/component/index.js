import template from './sw-cms-el-zen-tabs.html.twig';
import './sw-cms-el-zen-tabs.scss';

import { findBlock } from '../../../components/zen-grid/zen-grid.helper';
import { getStructureSettings, getStructureTabs, getTabTexts } from '../zen-tabs.helper';

const { Component, Mixin } = Shopware;

Component.register('sw-cms-el-zen-tabs', {
    template,

    emits: ['element-update'],

    mixins: [
        Mixin.getByName('cms-element'),
    ],

    computed: {
        tabs() {
            return getStructureTabs(findBlock(this.element.blockId)).map((tab) => {
                return { id: tab.id, title: getTabTexts(this.element, tab).title };
            });
        },

        activeTabId() {
            const activeTabId = Shopware.Store.get('zenTabs').activeTabs[this.element.blockId];

            return this.tabs.some(tab => tab.id === activeTabId) ? activeTabId : this.tabs[0]?.id;
        },

        settings() {
            return getStructureSettings(findBlock(this.element.blockId));
        },

        elemClasses() {
            return [`is--${this.settings.tabStyle}`];
        },

        listStyles() {
            return {
                'justify-content': this.settings.tabAlign,
            };
        },
    },

    created() {
        this.createdComponent();
    },

    methods: {
        createdComponent() {
            this.initElementConfig('zen-tabs');
        },

        onSelectTab(tab) {
            Shopware.Store.get('zenTabs').setActiveTab(this.element.blockId, tab.id);
        },
    },
});
