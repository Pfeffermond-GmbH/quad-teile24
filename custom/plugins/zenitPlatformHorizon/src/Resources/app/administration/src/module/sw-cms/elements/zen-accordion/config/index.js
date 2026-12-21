import template from './sw-cms-el-config-zen-accordion.html.twig';
import './sw-cms-el-config-zen-accordion.scss';

import { iconSVG } from '../../zen-features/icon';
import { ICON_NAMES } from '../../../constant/icons';

const { Component, Mixin } = Shopware;

Component.register('sw-cms-el-config-zen-accordion', {
    template,

    inject: ['feature'],

    emits: ['element-update'],

    mixins: [
        Mixin.getByName('cms-element'),
    ],

    data() {
        return {
            activeTabItem: null,

            // ui state only, it is not saved - holds the entries themselves instead of their
            // index, so an entry stays open while it is moved up or down
            openItems: [],
        };
    },

    computed: {
        tabItems() {
            return [
                { label: this.$t('sw-cms.elements.zenAccordion.config.tab.content'), name: 'content' },
                { label: this.$t('sw-cms.elements.zenAccordion.config.tab.settings'), name: 'settings' },
            ];
        },

        defaultTabItem() {
            return this.tabItems[0].name;
        },

        items() {
            if (this.element.config && this.element.config.accordionItems && Array.isArray(this.element.config.accordionItems.value)) {
                return this.element.config.accordionItems.value;
            }

            return [];
        },

        iconOptions() {
            const options = ICON_NAMES.map((icon) => {
                return { value: icon, label: icon };
            });

            return [
                { value: 'none', label: this.$t('sw-cms.elements.zenAccordion.config.content.options.none') },
                ...options,
            ];
        },

        headlineTagOptions() {
            return ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div'].map((tag) => {
                return { value: tag, label: tag };
            });
        },

        titleTagOptions() {
            return ['h2', 'h3', 'h4', 'h5', 'h6', 'div'].map((tag) => {
                return { value: tag, label: tag };
            });
        },

        displayModeOptions() {
            return [
                { value: 'single', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.displayModeSingle') },
                { value: 'multiple', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.displayModeMultiple') },
            ];
        },

        styleOptions() {
            return [
                { value: 'lines', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.styleLines') },
                { value: 'cards', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.styleCards') },
                { value: 'filled', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.styleFilled') },
            ];
        },

        verticalAlignOptions() {
            return [
                { value: 'flex-start', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.verticalAlignTop') },
                { value: 'center', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.verticalAlignCenter') },
                { value: 'flex-end', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.verticalAlignBottom') },
            ];
        },

        fontFamilyOptions() {
            return [
                { value: 'base', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.fontFamilyBase') },
                { value: 'headline', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.fontFamilyHeadline') },
            ];
        },

        fontWeightOptions() {
            return [
                { value: '100', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.fw100') },
                { value: '200', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.fw200') },
                { value: '300', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.fw300') },
                { value: '400', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.fw400') },
                { value: '500', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.fw500') },
                { value: '600', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.fw600') },
                { value: '700', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.fw700') },
                { value: '800', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.fw800') },
                { value: '900', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.fw900') },
            ];
        },

        textTransformOptions() {
            return [
                { value: 'none', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.textTransformNone') },
                { value: 'uppercase', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.textTransformUppercase') },
                { value: 'lowercase', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.textTransformLowercase') },
                { value: 'capitalize', label: this.$t('sw-cms.elements.zenAccordion.config.settings.options.textTransformCapitalize') },
            ];
        },
    },

    created() {
        this.createdComponent();
    },

    mounted() {
        // Set first item as active
        this.activeTabItem = this.tabItems[0].name;
    },

    methods: {
        createdComponent() {
            this.initElementConfig('zen-accordion');

            // the item list is the only array based config value and must never be undefined
            if (!Array.isArray(this.element.config.accordionItems.value)) {
                this.element.config.accordionItems.value = [];
            }
        },

        setActiveTabItem(item) {
            this.$emit('new-item-active', item);
            this.activeTabItem = item;
        },

        onAddItem() {
            this.items.push({
                title: '',
                content: '',
                icon: 'none',
                anchor: '',
                expanded: false,
            });

            // a new entry is opened right away, as it has to be filled in
            this.openItems.push(this.items[this.items.length - 1]);

            this.$emit('element-update', this.element);
        },

        onRemoveItem(index) {
            const removed = this.items.splice(index, 1)[0];

            this.openItems = this.openItems.filter(item => item !== removed);

            this.$emit('element-update', this.element);
        },

        onMoveItem(index, offset) {
            const target = index + offset;

            if (target < 0 || target > this.items.length - 1) {
                return;
            }

            const item = this.items.splice(index, 1)[0];
            this.items.splice(target, 0, item);

            this.$emit('element-update', this.element);
        },

        isItemOpen(accordionItem) {
            return this.openItems.includes(accordionItem);
        },

        onToggleItem(accordionItem) {
            if (this.isItemOpen(accordionItem)) {
                this.openItems = this.openItems.filter(item => item !== accordionItem);

                return;
            }

            this.openItems.push(accordionItem);
        },

        onToggleAll(open) {
            this.openItems = open ? [...this.items] : [];
        },

        onChangeContent(accordionItem, content) {
            if (content === accordionItem.content) {
                return;
            }

            accordionItem.content = content;

            this.$emit('element-update', this.element);
        },

        // the anchor ends up as id and in the url, so it is reduced to a clean slug while typing
        onChangeAnchor(accordionItem, value) {
            accordionItem.anchor = (value || '')
                .toLowerCase()
                .replace(/^#/, '')
                .replace(/\s+/g, '-')
                .replace(/[^a-z0-9\-_]/g, '');

            this.$emit('element-update', this.element);
        },

        onChangeExpanded(index, value) {
            // in single mode only one entry can be open, so all others are closed
            if (value && this.element.config.displayMode.value === 'single') {
                this.items.forEach((item, position) => {
                    if (position !== index) {
                        item.expanded = false;
                    }
                });
            }

            this.$emit('element-update', this.element);
        },

        onChangeDisplayMode(value) {
            if (value !== 'single') {
                this.$emit('element-update', this.element);

                return;
            }

            // keep only the first expanded entry, as single mode allows one open entry
            let hasExpanded = false;

            this.items.forEach((item) => {
                if (item.expanded && hasExpanded) {
                    item.expanded = false;
                }

                hasExpanded = hasExpanded || item.expanded;
            });

            this.$emit('element-update', this.element);
        },

        onChangeSwitch() {
            this.$emit('element-update', this.element);
        },

        getIconSVG(icon) {
            return iconSVG(icon);
        },
    },
});
