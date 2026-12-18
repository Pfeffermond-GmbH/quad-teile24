import template from './sw-cms-el-config-zen-code.html.twig';
import './sw-cms-el-config-zen-code.scss';

const { Component, Mixin } = Shopware;

Component.register('sw-cms-el-config-zen-code', {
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
                { label: this.$t('sw-cms.elements.zenCode.config.tab.contentHTML'), name: 'contentHTML' },
                { label: this.$t('sw-cms.elements.zenCode.config.tab.contentCSS'), name: 'contentCSS' },
                { label: this.$t('sw-cms.elements.zenCode.config.tab.contentJS'), name: 'contentJS' },
            ];
        },

        defaultTabItem() {
            return this.tabItems[0].name;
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
            this.initElementConfig('zen-code');
        },

        setActiveTabItem(item) {
            this.$emit('new-item-active', item);
            this.activeTabItem = item;
        },
    }
});
