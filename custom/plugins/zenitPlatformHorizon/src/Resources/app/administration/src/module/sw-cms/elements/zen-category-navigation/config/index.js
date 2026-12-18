import template from './sw-cms-el-config-zen-category-navigation.html.twig';
import './sw-cms-el-config-zen-category-navigation.scss';

const { Component, Mixin } = Shopware;
const { Criteria, EntityCollection } = Shopware.Data;

Component.register('sw-cms-el-config-zen-category-navigation', {
    template,

    inject: [
        'repositoryFactory',
    ],

    emits: ['element-update'],

    mixins: [
        Mixin.getByName('cms-element')
    ],

    data() {
        return {
            categoryCollection: undefined,
        };
    },

    computed: {
        categoryRepository() {
            return this.repositoryFactory.create('category');
        },

        modeOptions() {
            return [
                { value: 'default', label: this.$t('sw-cms.elements.zenCategoryNavigation.config.settings.options.default') },
                { value: 'customEntryPoint', label: this.$t('sw-cms.elements.zenCategoryNavigation.config.settings.options.customEntryPoint') },
                { value: 'inPathOnly', label: this.$t('sw-cms.elements.zenCategoryNavigation.config.settings.options.inPathOnly') },
                { value: 'subcategoriesOnly', label: this.$t('sw-cms.elements.zenCategoryNavigation.config.settings.options.subcategoriesOnly') },
            ];
        }
    },

    watch: {
        'element.config.category.value': {
            async handler(newVal) {
                if (newVal) {
                    this.categoryCollection = await this.getCategoryCollection(newVal);
                } else {
                    this.categoryCollection = this.getEmptyCategoryCollection();
                }
            },
            immediate: true,
        },
    },

    created() {
        this.createdComponent();
    },

    methods: {
        createdComponent() {
            this.categoryCollection = this.getEmptyCategoryCollection();
            this.initElementConfig('zen-category-navigation');
        },

        getEmptyCategoryCollection() {
            return new EntityCollection(
                this.categoryRepository.route,
                this.categoryRepository.entityName,
                Shopware.Context.api,
            );
        },

        getCategoryCollection(categoryId) {
            const categoryCriteria = (new Criteria(1, 25)).addFilter(Criteria.equals('id', categoryId));
            return this.categoryRepository.search(categoryCriteria);
        },

        replaceCategorySelection(category) {
            this.element.config.category.value = category.id;
            this.$emit('element-update', this.element);
        },

        removeCategorySelection() {
            this.element.config.category.value = null;
            this.$emit('element-update', this.element);
        },
    },
});
