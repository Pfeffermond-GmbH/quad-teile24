import template from './sw-cms-el-config-zen-divider.html.twig';
import './sw-cms-el-config-zen-divider.scss';

const { Component, Mixin } = Shopware;

Component.register('sw-cms-el-config-zen-divider', {
    template,

    emits: ['element-update'],

    mixins: [
        Mixin.getByName('cms-element')
    ],

    data() {
        return {
            activeTabItem: null,
        };
    },

    computed: {
        tabItems() {
            return [
                { label: this.$t('sw-cms.elements.zenDivider.config.tab.content'), name: 'content' },
                { label: this.$t('sw-cms.elements.zenDivider.config.tab.textSettings'), name: 'textSettings' },
            ];
        },

        defaultTabItem() {
            return this.tabItems[0].name;
        },

        dividerStyleOptions() {
            return [
                { value: 'solid', label: this.$t('sw-cms.elements.zenDivider.config.content.options.solid') },
                { value: 'dotted', label: this.$t('sw-cms.elements.zenDivider.config.content.options.dotted') },
                { value: 'dashed', label: this.$t('sw-cms.elements.zenDivider.config.content.options.dashed') },
            ];
        },

        hTagOptions() {
            return [
                { value: 'div', label: this.$t('sw-cms.elements.zenDivider.config.content.options.none') },
                { value: 'h1', label: this.$t('sw-cms.elements.zenDivider.config.content.options.h1') },
                { value: 'h2', label: this.$t('sw-cms.elements.zenDivider.config.content.options.h2') },
                { value: 'h3', label: this.$t('sw-cms.elements.zenDivider.config.content.options.h3') },
                { value: 'h4', label: this.$t('sw-cms.elements.zenDivider.config.content.options.h4') },
                { value: 'h5', label: this.$t('sw-cms.elements.zenDivider.config.content.options.h5') },
                { value: 'h6', label: this.$t('sw-cms.elements.zenDivider.config.content.options.h6') },
            ];
        },

        verticalAlignOptions() {
            return [
                { value: 'flex-start', label: this.$t('sw-cms.elements.zenDivider.config.settings.label.verticalAlignTop') },
                { value: 'center', label: this.$t('sw-cms.elements.zenDivider.config.settings.label.verticalAlignCenter') },
                { value: 'flex-end', label: this.$t('sw-cms.elements.zenDivider.config.settings.label.verticalAlignBottom') },
            ];
        },

        horizontalAlignOptions() {
            return [
                { value: 'flex-start', label: this.$t('sw-cms.elements.zenDivider.config.settings.label.horizontalAlignStart') },
                { value: 'center', label: this.$t('sw-cms.elements.zenDivider.config.settings.label.horizontalAlignCenter') },
                { value: 'flex-end', label: this.$t('sw-cms.elements.zenDivider.config.settings.label.horizontalAlignEnd') },
            ];
        },

        fontFamilyOptions() {
            return [
                { value: 'base', label: this.$t('sw-cms.elements.zenDivider.config.settings.options.fontFamilyBase') },
                { value: 'headline', label: this.$t('sw-cms.elements.zenDivider.config.settings.options.fontFamilyHeadline') },
            ];
        },

        textAlignOptions() {
            return [
                { value: 'left', label: this.$t('sw-cms.elements.zenDivider.config.settings.label.textAlignLeft') },
                { value: 'center', label: this.$t('sw-cms.elements.zenDivider.config.settings.label.textAlignCenter') },
                { value: 'right', label: this.$t('sw-cms.elements.zenDivider.config.settings.label.textAlignRight') },
            ];
        },

        fontWeightOptions() {
            return [
                { value: '100', label: this.$t('sw-cms.elements.zenDivider.config.settings.options.fw100') },
                { value: '200', label: this.$t('sw-cms.elements.zenDivider.config.settings.options.fw200') },
                { value: '300', label: this.$t('sw-cms.elements.zenDivider.config.settings.options.fw300') },
                { value: '400', label: this.$t('sw-cms.elements.zenDivider.config.settings.options.fw400') },
                { value: '500', label: this.$t('sw-cms.elements.zenDivider.config.settings.options.fw500') },
                { value: '600', label: this.$t('sw-cms.elements.zenDivider.config.settings.options.fw600') },
                { value: '700', label: this.$t('sw-cms.elements.zenDivider.config.settings.options.fw700') },
                { value: '800', label: this.$t('sw-cms.elements.zenDivider.config.settings.options.fw800') },
                { value: '900', label: this.$t('sw-cms.elements.zenDivider.config.settings.options.fw900') }, 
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
            this.initElementConfig('zen-divider');
        },

        setActiveTabItem(item) {
            this.$emit('new-item-active', item);
            this.activeTabItem = item;
        },
    }
});
