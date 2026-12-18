import template from './sw-cms-el-config-zen-category-listing.html.twig';
import './sw-cms-el-config-zen-category-listing.scss';

const {Component, Mixin, Filter} = Shopware;
const { Criteria, EntityCollection } = Shopware.Data;

Component.register('sw-cms-el-config-zen-category-listing', {
    template,

    inject: ['repositoryFactory'],

    emits: ['element-update'],

    mixins: [
        Mixin.getByName('cms-element')
    ],

    data() {
        return {
            activeTabItem: null,
            mediaModalIsOpen: false,
            initialFolderId: null,
            categoryCollection: [],
            customCategoryCollection: [],
        };
    },

    watch: {
        'element.config.category.value': {
            async handler(newVal) {
                if (Array.isArray(newVal) && newVal.length > 0) {
                    this.categoryCollection = await this.getCategoryCollection(newVal);
                } else {
                    this.categoryCollection = this.getEmptyCategoryCollection();
                }
            },
            immediate: true,
        },
        'element.config.categoryList.value': {
            async handler(newVal) {
                if (Array.isArray(newVal) && newVal.length > 0) {
                    this.customCategoryCollection = await this.getCategoryCollection(newVal);
                } else {
                    this.customCategoryCollection = this.getEmptyCategoryCollection();
                }
            },
            immediate: true,
        },
    },

    computed: {
        categoryRepository() {
            return this.repositoryFactory.create('category');
        },

        tabItems() {
            return [
                { label: this.$t('sw-cms.elements.zenCategoryListing.config.tab.content'), name: 'content' },
                { label: this.$t('sw-cms.elements.zenCategoryListing.config.tab.basicSettings'), name: 'basicSettings' },
                { label: this.$t('sw-cms.elements.zenCategoryListing.config.tab.textSettings'), name: 'textSettings' },
                { label: this.$t('sw-cms.elements.zenCategoryListing.config.tab.imageSettings'), name: 'imageSettings' },
            ];
        },

        defaultTabItem() {
            return this.tabItems[0].name;
        },

        onOutSelected() {
            const substring = '-out';
            return !!this.element.config.animationIn.value.includes(substring);
        },

        onInSelected() {
            const substring = '-in';
            return !!this.element.config.animationIn.value.includes(substring);
        },

        onCenterSelected() {
            return this.element.config.textPosition.value === 'next-to-image' && this.element.config.textHorizontalAlign.value === 'center';
        },

        assetFilter() {
            return Filter.getByName('asset');
        },

        layoutOptions() {
            return [
                { value: 'imageText', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.imageText') },
                { value: 'image', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.image') },
                { value: 'text', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.text') },
            ];
        },

        navigationArrowsOptions() {
            return [
                { value: 'none', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.label.navigationPositionNone') },
                { value: 'inside', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.label.navigationPositionInside') },
                { value: 'outside', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.label.navigationPositionOutside') },
            ];
        },

        elementBorderStyleOptions() {
            return [
                { value: 'solid', label: 'Solid' },
                { value: 'dotted', label: 'Dotted' },
                { value: 'dashed', label: 'Dashed' },
            ];
        },

        animationInOptions() {
            return [
                { value: 'none', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.none') },
                { value: 'fade-out', label: 'fade-out' },
                { value: 'fade-out-top', label: 'fade-out-top' },
                { value: 'slide-out-top', label: 'slide-out-top' },
                { value: 'slide-out-bottom', label: 'slide-out-bottom' },
                { value: 'slide-out-left', label: 'slide-out-left' },
                { value: 'slide-out-right', label: 'slide-out-right' },
                { value: 'slide-out-bck-center', label: 'slide-out-bck-center' },
                { value: 'slide-out-blurred-top', label: 'slide-out-blurred-top' },
                { value: 'slide-out-blurred-bottom', label: 'slide-out-blurred-bottom' },
                { value: 'puff-out-center', label: 'puff-out-center' },
                { value: 'flip-out-hor-top', label: 'flip-out-hor-top' },
                { value: 'flip-out-hor-bottom', label: 'flip-out-hor-bottom' },
                { value: 'fade-in', label: 'fade-in' },
                { value: 'fade-in-top', label: 'fade-in-top' },
                { value: 'slide-in-top', label: 'slide-in-top' },
                { value: 'slide-in-bottom', label: 'slide-in-bottom' },
                { value: 'slide-in-left', label: 'slide-in-left' },
                { value: 'slide-in-right', label: 'slide-in-right' },
                { value: 'slide-in-bck-center', label: 'slide-in-bck-center' },
                { value: 'slide-in-blurred-top', label: 'slide-in-blurred-top' },
                { value: 'slide-in-blurred-bottom', label: 'slide-in-blurred-bottom' },
                { value: 'puff-in-center', label: 'puff-in-center' },
                { value: 'flip-in-hor-top', label: 'flip-in-hor-top' },
                { value: 'flip-in-hor-bottom', label: 'flip-in-hor-bottom' },
            ];
        },

        animationOutOptions() {
            return [
                { value: 'none', disabled: this.onOutSelected, label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.none') },
                { value: 'fade-out', disabled: this.onOutSelected, label: 'fade-out' },
                { value: 'fade-out-top', disabled: this.onOutSelected, label: 'fade-out-top' },
                { value: 'slide-out-top', disabled: this.onOutSelected, label: 'slide-out-top' },
                { value: 'slide-out-bottom', disabled: this.onOutSelected, label: 'slide-out-bottom' },
                { value: 'slide-out-left', disabled: this.onOutSelected, label: 'slide-out-left' },
                { value: 'slide-out-right', disabled: this.onOutSelected, label: 'slide-out-right' },
                { value: 'slide-out-bck-center', disabled: this.onOutSelected, label: 'slide-out-bck-center' },
                { value: 'slide-out-blurred-top', disabled: this.onOutSelected, label: 'slide-out-blurred-top' },
                { value: 'slide-out-blurred-bottom', disabled: this.onOutSelected, label: 'slide-out-blurred-bottom' },
                { value: 'puff-out-center', disabled: this.onOutSelected, label: 'puff-out-center' },
                { value: 'flip-out-hor-top', disabled: this.onOutSelected, label: 'flip-out-hor-top' },
                { value: 'flip-out-hor-bottom', disabled: this.onOutSelected, label: 'flip-out-hor-bottom' },
                { value: 'fade-in', disabled: this.onInSelected, label: 'fade-in' },
                { value: 'fade-in-top', disabled: this.onInSelected, label: 'fade-in-top' },
                { value: 'slide-in-top', disabled: this.onInSelected, label: 'slide-in-top' },
                { value: 'slide-in-bottom', disabled: this.onInSelected, label: 'slide-in-bottom' },
                { value: 'slide-in-left', disabled: this.onInSelected, label: 'slide-in-left' },
                { value: 'slide-in-right', disabled: this.onInSelected, label: 'slide-in-right' },
                { value: 'slide-in-bck-center', disabled: this.onInSelected, label: 'slide-in-bck-center' },
                { value: 'slide-in-blurred-top', disabled: this.onInSelected, label: 'slide-in-blurred-top' },
                { value: 'slide-in-blurred-bottom', disabled: this.onInSelected, label: 'slide-in-blurred-bottom' },
                { value: 'puff-in-center', disabled: this.onInSelected, label: 'puff-in-center' },
                { value: 'flip-in-hor-top', disabled: this.onInSelected, label: 'flip-in-hor-top' },
                { value: 'flip-in-hor-bottom', disabled: this.onInSelected, label: 'flip-in-hor-bottom' },
            ];
        },

        fontFamilyOptions() {
            return [
                { value: 'base', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.fontFamilyBase') },
                { value: 'headline', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.fontFamilyHeadline') },
            ];
        },

        textAlignOptions() {
            return [
                { value: 'left', label: this.$t('sw-cms.elements.general.config.label.textAlignLeft') },
                { value: 'center', label: this.$t('sw-cms.elements.general.config.label.textAlignCenter') },
                { value: 'right', label: this.$t('sw-cms.elements.general.config.label.textAlignRight') },
            ];
        },

        fontWeightOptions() {
            return [
                { value: '100', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.fw100') },
                { value: '200', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.fw200') },
                { value: '300', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.fw300') },
                { value: '400', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.fw400') },
                { value: '500', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.fw500') },
                { value: '600', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.fw600') },
                { value: '700', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.fw700') },
                { value: '800', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.fw800') },
                { value: '900', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.fw900') },
            ];
        },

        textPositionOptions() {
            return [
                { value: 'over-image', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.over-image') },
                { value: 'next-to-image', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.next-to-image') },
            ];
        },

        textHorizontalAlignOptions() {
            return [
                { value: 'flex-start', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignStart') },
                { value: 'center', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignCenter') },
                { value: 'flex-end', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignEnd') },
            ];
        },

        textVerticalAlignOptions() {
            return [
                { value: 'flex-start', label: this.$t('sw-cms.elements.general.config.label.verticalAlignTop') },
                { value: 'center', disabled: this.onCenterSelected, label: this.$t('sw-cms.elements.general.config.label.verticalAlignCenter') },
                { value: 'flex-end', label: this.$t('sw-cms.elements.general.config.label.verticalAlignBottom') },
            ];
        },

        textHoverOptions() {
            return [
                { value: 'none', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.none') },
                { value: 'show-arrow', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.showArrow') },
                { value: 'distance-arrow', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.distanceArrow') },
            ];
        },

        displayModeOptions() {
            return [
                { value: 'contain', label: this.$t('sw-cms.elements.general.config.label.displayModeContain') },
                { value: 'cover', label: this.$t('sw-cms.elements.general.config.label.displayModeCover') },
            ];
        },

        imageHorizontalAlignOptions() {
            return [
                { value: 'left', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignLeft') },
                { value: 'center', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignCenter') },
                { value: 'right', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignRight') },
            ];
        },

        imageVerticalAlignOptions() {
            return [
                { value: 'top', label: this.$t('sw-cms.elements.general.config.label.verticalAlignTop') },
                { value: 'center', label: this.$t('sw-cms.elements.general.config.label.verticalAlignCenter') },
                { value: 'bottom', label: this.$t('sw-cms.elements.general.config.label.verticalAlignBottom') },
            ];
        },

        gradientAngleOptions() {
            return [
                { value: 'to top', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.toTop') },
                { value: 'to right', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.toRight') },
                { value: 'to bottom', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.toBottom') },
                { value: 'to left', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.toLeft') },
            ];
        },

        imageHoverOptions() {
            return [
                { value: 'none', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.none') },
                { value: 'zoom', label: this.$t('sw-cms.elements.zenCategoryListing.config.settings.options.imageZoom') },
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
            this.categoryCollection = this.getEmptyCategoryCollection();
            this.initElementConfig('zen-category-listing');
        },

        setActiveTabItem(item) {
            this.$emit('new-item-active', item);
            this.activeTabItem = item;
        },

        getEmptyCategoryCollection() {
            return new EntityCollection(
                this.categoryRepository.route,
                this.categoryRepository.entityName,
                Shopware.Context.api,
            );
        },

        getCategoryCollection(categoryIds) {
            const ids = Array.isArray(categoryIds) ? categoryIds : [categoryIds];
            const criteria = new Criteria(1, 25);

            if (ids.length > 0 && ids[0]) {
                criteria.addFilter(Criteria.equalsAny('id', ids));
            }

            return this.categoryRepository.search(criteria).then((result) => {
                // clean invalid categoryIds
                const categories = ids
                    .map(id => result.get(id))
                    .filter(category => category && category.id);

                const categoryIds = categories.map(c => c.id);


                if (this.element?.config?.categoryList?.value) {
                    const currentIds = this.element.config.categoryList.value;
                    const cleanedIds = currentIds.filter(id => categoryIds.includes(id));

                    if (JSON.stringify(currentIds) !== JSON.stringify(cleanedIds)) {
                        this.element.config.categoryList.value = cleanedIds;
                        this.$emit('element-update', this.element);
                    }
                }

                if (this.element?.config?.category?.value) {
                    const currentIds = this.element.config.category.value;
                    const cleanedIds = currentIds.filter(id => categoryIds.includes(id));

                    if (JSON.stringify(currentIds) !== JSON.stringify(cleanedIds)) {
                        this.element.config.category.value = cleanedIds;
                        this.$emit('element-update', this.element);
                    }
                }

                return new EntityCollection(
                    '/category',
                    'category',
                    Shopware.Context.api,
                    new Criteria(),
                    categories
                );
            });
        },

        addCategoryToSelection(category) {
            const categoryId = category.id;
            const selectedCategories = [].concat(this.element.config.category.value || []);

            if (!selectedCategories.includes(categoryId)) {
                selectedCategories.push(categoryId);
            }

            this.element.config.category.value = selectedCategories;
            this.$emit('element-update', this.element);
        },

        addCategoryToCustomSelection(category) {
            const categoryId = category.id;
            const selectedCategories = [].concat(this.element.config.categoryList.value || []);

            if (!selectedCategories.includes(categoryId)) {
                selectedCategories.push(categoryId);
            }

            this.element.config.categoryList.value = selectedCategories;
            this.$emit('element-update', this.element);
        },

        removeCategoryFromSelection(category) {
            const categoryId = category.id;
            const selectedCategories = [].concat(this.element.config.category.value || []);

            this.element.config.category.value = selectedCategories.filter(id => id !== categoryId);
            this.$emit('element-update', this.element);
        },

        removeCategoryFromCustomSelection(category) {
            const categoryId = category.id;
            const selectedCategories = [].concat(this.element.config.categoryList.value || []);

            this.element.config.categoryList.value = selectedCategories.filter(id => id !== categoryId);
            this.$emit('element-update', this.element);
        },

        onChangeAnimationInMode() {
            const substringIn = '-in';
            const substringOut = '-out';

            if (this.element.config.animationIn.value === 'none') {
                this.element.config.animationOut.value = 'none';
            }

            if (this.element.config.animationIn.value.includes(substringIn) && this.element.config.animationOut.value.includes(substringIn)) {
                this.element.config.animationOut.value = 'fade-out';
            }

            if (this.element.config.animationIn.value.includes(substringOut) && this.element.config.animationOut.value.includes(substringOut)) {
                this.element.config.animationOut.value = 'fade-in';
            }

            this.$emit('element-update', this.element);
        },

        onChangeGutter(event) {
            const value = event.target.value;
            const pixelRegex = /^(\d*\.?\d+)px$/;

            if (!pixelRegex.test(value)) {
                const parsedValue = parseFloat(value);

                if (!isNaN(parsedValue)) {
                    this.element.config.gutter.value = parsedValue + 'px';
                } else {
                    this.element.config.gutter.value = '0px';
                }
            }
        },

        onChangeTextPosition(value) {
            if (value === 'next-to-image') {
                if (this.element.config.textHorizontalAlign.value === 'center' && this.element.config.textVerticalAlign.value === 'center') {
                    this.element.config.textVerticalAlign.value = 'flex-end';
                }
            }

            this.$emit('element-update', this.element);
        },

        onChangeHorizontalTextAlign(value) {
            if (this.element.config.textPosition.value === 'next-to-image') {
                if (value === 'center' && this.element.config.textVerticalAlign.value === 'center') {
                    this.element.config.textVerticalAlign.value = 'flex-end';
                }

                // Reset text widths to ensure image is visible
                if (value === 'flex-start' || value === 'flex-start') {
                    this.element.config.textMinWidth.value = null;
                    this.element.config.textMaxWidth.value = null;
                }
            }

            this.$emit('element-update', this.element);
        },

        onChangeVerticalTextAlign(value) {
            if (this.element.config.textPosition.value === 'next-to-image') {
                if (this.element.config.textHorizontalAlign.value === 'center' && value === 'center') {
                    this.element.config.textVerticalAlign.value = 'flex-end';
                }
            }

            this.$emit('element-update', this.element);
        },

        onChangeMinHeight(value) {
            this.element.config.minHeight.value = value === null ? '' : value;

            this.$emit('element-update', this.element);
        },

        onChangeSlider(val) {
            if (val === false) {
                this.element.config.sliderXS.value = false;
                this.element.config.sliderSM.value = false;
                this.element.config.sliderMD.value = false;
                this.element.config.sliderLG.value = false;
                this.element.config.sliderXL.value = false;
                this.element.config.sliderXXL.value = false;
            }

            this.$emit('element-update', this.element);
        },

        onToggleCustomEntryPoint(value) {
            if (value) {
                this.element.config.customCategoryList.value = false;
            }
        },
        onToggleCustomCategoryList(value) {
            if (value) {
                this.element.config.customEntryPoint.value = false;
            }
        }
    },
});