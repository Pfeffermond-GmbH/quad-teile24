import template from './sw-cms-el-config-zen-breadcrumb.html.twig';

const {Component} = Shopware;

Component.register('sw-cms-el-config-zen-breadcrumb', {
    template,

    emits: ['element-update'],

    mixins: [
        Shopware.Mixin.getByName('cms-element')
    ],

    computed: {
        horizontalAlignOptions() {
            return [
                { value: 'flex-start', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignStart') },
                { value: 'center', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignCenter') },
                { value: 'flex-end', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignEnd') },
            ];
        }
    },

    created() {
        this.createdComponent();
    },

    methods: {
        createdComponent() {
            this.initElementConfig('zen-breadcrumb');
        }
    }
});
