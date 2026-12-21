import template from './sw-cms-el-config-zen-image-slider.html.twig';
import './sw-cms-el-config-zen-image-slider.scss';

const { Component, Mixin } = Shopware;
const { createTextEditorDataMappingButton } = Component.getComponentHelper();
const { moveItem, object: { cloneDeep } } = Shopware.Utils;
const Criteria = Shopware.Data.Criteria;

Component.register('sw-cms-el-config-zen-image-slider', {
    template,

    inject: ['repositoryFactory', 'feature'],

    emits: ['element-update'],

    mixins: [
        Mixin.getByName('cms-element'),
    ],

    data() {
        return {
            activeTabItem: null,
            mediaModalIsOpen: false,
            initialFolderId: null,
            entity: this.element,
            mediaItems: [],
            replaceable: true,
            duplicatable: true,
            replaceMediaModalIsOpen: false,
            replaceMediaUploadModalIsOpen: false,
            currentMediaItem: null,
            currentIndex: null
        };
    },

    mediaItemDefaults: {
        text: {
            source: 'static',
            value: '',
        },
        headlineScale: false,
        textScale: false,
        ariaLabel: null,
        color: '#ffffff',
        backgroundColor: 'transparent',
        backgroundBlur: '0px',
        textBorderRadius: false,
        textBorderRadiusTopLeft: '3px',
        textBorderRadiusTopRight: '3px',
        textBorderRadiusBottomRight: '3px',
        textBorderRadiusBottomLeft: '3px',
        textPaddings: false,
        textPaddingTop: '8px',
        textPaddingRight: '16px',
        textPaddingBottom: '8px',
        textPaddingLeft: '16px',
        textMargins: false,
        textMarginTop: '20px',
        textMarginRight: '10%',
        textMarginBottom: '20px',
        textMarginLeft: '10%',
        verticalTextAlign: 'center',
        horizontalTextAlign: 'flex-start',
        textMinWidth: null,
        textMaxWidth: '600px',
        horizontalImageAlign: 'center',
        verticalImageAlign: 'center',
        overlay: false,
        overlayColor: '#000000',
        overlayOpacity: '50%',
        imageBorderRadius: false,
        imageBorderRadiusTopLeft: '6px',
        imageBorderRadiusTopRight: '6px',
        imageBorderRadiusBottomRight: '6px',
        imageBorderRadiusBottomLeft: '6px',
        isDecorative: false,
        useFetchPriority: false,
        animationIn: 'none',
        animation: 'none',
        customItemClasses: null,
    },

    computed: {
        tabItems() {
            const baseTabs = [
                { label: this.$t('sw-cms.elements.general.config.tab.content'), name: 'content' },
                { label: this.$t('sw-cms.elements.general.config.tab.settings'), name: 'settings' },
            ];

            const dynamicTabs = this.items
                .filter((item) => item.mediaUrl) // Nur Tabs mit Media
                .map((item, index) => ({
                    label: this.$t('sw-cms.elements.zenImageSlider.config.tab.item') + (index + 1),
                    name: `item${index + 1}`
                }));

            return [...baseTabs, ...dynamicTabs];
        },

        defaultTabItem() {
            return this.tabItems[0].name;
        },

        uploadTag() {
            return `cms-element-media-config-${this.element.id}`;
        },

        mediaRepository() {
            return this.repositoryFactory.create('media');
        },

        defaultFolderName() {
            return this.cmsPageState.pageEntityName;
        },

        items() {
            if (this.element.config && this.element.config.sliderItems && this.element.config.sliderItems.value) {
                return this.element.config.sliderItems.value;
            }

            return [];
        },

        displayModeOptions() {
            return [
                { value: 'standard', label: this.$t('sw-cms.elements.general.config.label.displayModeStandard') },
                { value: 'contain', label: this.$t('sw-cms.elements.general.config.label.displayModeContain') },
                { value: 'cover', label: this.$t('sw-cms.elements.general.config.label.displayModeCover') },
            ];
        },

        horizontalAlignOptions() {
            return [
                { value: 'flex-start', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignLeft') },
                { value: 'center', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignCenter') },
                { value: 'flex-end', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignRight') },
            ];
        },

        verticalAlignOptions() {
            return [
                { value: 'flex-start', label: this.$t('sw-cms.elements.general.config.label.verticalAlignTop') },
                { value: 'center', label: this.$t('sw-cms.elements.general.config.label.verticalAlignCenter') },
                { value: 'flex-end', label: this.$t('sw-cms.elements.general.config.label.verticalAlignBottom') },
            ];
        },

        navigationArrowOptions() {
            return [
                { value: 'none', label: this.$t('sw-cms.elements.imageSlider.config.label.navigationPositionNone') },
                { value: 'inside', label: this.$t('sw-cms.elements.imageSlider.config.label.navigationPositionInside') },
                { value: 'outside', label: this.$t('sw-cms.elements.imageSlider.config.label.navigationPositionOutside') },
            ];
        },

        navigationDotsOptions() {
            return [
                { value: 'none', label: this.$t('sw-cms.elements.imageSlider.config.label.navigationPositionNone') },
                { value: 'inside', label: this.$t('sw-cms.elements.imageSlider.config.label.navigationPositionInside') },
                { value: 'outside', label: this.$t('sw-cms.elements.imageSlider.config.label.navigationPositionOutside') },
            ];
        },

        modeOptions() {
            return [
                { value: 'carousel', label: this.$t('sw-cms.elements.zenImageSlider.config.settings.options.carousel') },
                { value: 'gallery', label: this.$t('sw-cms.elements.zenImageSlider.config.settings.options.gallery') },
            ];
        },

        axisOptions() {
            return [
                { value: 'horizontal', label: this.$t('sw-cms.elements.zenImageSlider.config.settings.options.horizontal') },
                { value: 'vertical', label: this.$t('sw-cms.elements.zenImageSlider.config.settings.options.vertical') },
            ];
        },

        lazyLoadingOptions() {
            return [
                { value: 'inherit', label: this.$t('sw-cms.elements.zenImageSlider.config.settings.options.inherit') },
                { value: 'lazy', label: 'lazy' },
                { value: 'eager', label: 'eager' },
            ];
        },

        horizontalTextAlignOptions() {
            return [
                { value: 'flex-start', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignStart') },
                { value: 'center', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignCenter') },
                { value: 'flex-end', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignEnd') },
            ];
        },

        verticalTextAlignOptions() {
            return [
                { value: 'flex-start', label: this.$t('sw-cms.elements.general.config.label.verticalAlignTop') },
                { value: 'center', label: this.$t('sw-cms.elements.general.config.label.verticalAlignCenter') },
                { value: 'flex-end', label: this.$t('sw-cms.elements.general.config.label.verticalAlignBottom') },
            ];
        },

        horizontalImageAlignOptions() {
            return [
                { value: 'left', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignLeft') },
                { value: 'center', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignCenter') },
                { value: 'right', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignRight') },
            ];
        },

        verticalImageAlignOptions() {
            return [
                { value: 'top', label: this.$t('sw-cms.elements.general.config.label.verticalAlignTop') },
                { value: 'center', label: this.$t('sw-cms.elements.general.config.label.verticalAlignCenter') },
                { value: 'bottom', label: this.$t('sw-cms.elements.general.config.label.verticalAlignBottom') },
            ];
        },

        animationInOptions() {
            return [
                { value: 'none', label: this.$t('sw-cms.elements.zenImageSlider.config.item.options.none') },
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

        animationOptions() {
            return [
                { value: 'none', label: this.$t('sw-cms.elements.zenImageSlider.config.item.options.none') },
                { value: 'zoom', label: this.$t('sw-cms.elements.zenImageSlider.config.item.options.imageZoom') },
                { value: 'parallax-mousemove', label: this.$t('sw-cms.elements.zenImageSlider.config.item.options.parallaxMouseMove') },
                { value: 'kenburns-bottom-left', label: this.$t('sw-cms.elements.zenImageSlider.config.item.options.kenburnsBottomLeft') },
                { value: 'kenburns-top-right', label: this.$t('sw-cms.elements.zenImageSlider.config.item.options.kenburnsTopRight') },
            ];
        },

        availableDataMappings() {
            let mappings = [];

            Object.entries(Shopware.Store.get('cmsPage').currentMappingTypes).forEach((entry) => {
                const [
                    type,
                    value,
                ] = entry;

                if (type === 'string') {
                    mappings = [
                        ...mappings,
                        ...value,
                    ];
                }
            });

            return mappings;
        },

        customTextEditorButtons() {
            return [
                createTextEditorDataMappingButton(() => this.availableDataMappings),
            ];
        }
    },

    created() {
        this.createdComponent();
        this.initMultipleItems();
        this.onChangeItems();
    },

    mounted() {
        // Set first item as active
        this.activeTabItem = this.tabItems[0].name;
        this.startPreviewObserver();
    },

    beforeDestroy() {
        this.cleanupPreviewObserver();
    },

    methods: {
        cleanupPreviewObserver() {
            if (this.previewObserver) {
                this.previewObserver.disconnect();
                this.previewObserver = null;
            }
        },

        startPreviewObserver() {
            this.cleanupPreviewObserver();

            const container = this.$el.querySelector('.zen-image-slider-previews');
            if (!container) return;

            let debounceTimeout = null;
            this.previewObserver = new MutationObserver(() => {
                if (debounceTimeout) {
                    clearTimeout(debounceTimeout);
                }

                debounceTimeout = setTimeout(() => {
                    this.updateTabsFromPreviews();
                    debounceTimeout = null;
                }, 100);
            });

            this.previewObserver.observe(container, {
                childList: true,
                subtree: true,
            });
        },

        updateTabsFromPreviews() {
            const previews = this.$el.querySelectorAll('.zen-image-slider-previews .sw-media-preview-v2');
            const tabButtons = this.$el.querySelectorAll('.mt-tabs .mt-tabs__item');

            if (!tabButtons || !previews) return;

            previews.forEach((preview) => {
                const index = parseInt(preview.getAttribute('data-preview-index'), 10);

                if (isNaN(index)) return;

                const tab = tabButtons[index + 2]; // offset

                if (!tab) return;

                const clonedPreview = preview.cloneNode(true);
                clonedPreview.classList.add('zen-preview-in-tab');

                tab.replaceChildren(clonedPreview);
            });
        },

        onClickTab(index) {
            this.element.currentItem = index;
        },

        onNewItemActive(item) {
            this.$emit('new-item-active', item);
            this.activeTabItem = item;

            if (item.startsWith('item')) {
                const index = parseInt(item.replace('item', '')) - 1;
                this.onClickTab(index);
            }
        },

        async createdComponent() {
            this.initElementConfig('zen-image-slider');

            await this.initSliderItems();
        },

        async initSliderItems() {
            if (this.element.config.sliderItems.source !== 'default' && this.element.config.sliderItems.value.length > 0) {
                const mediaIds = this.element.config.sliderItems.value.map((configElement) => {
                    return configElement.mediaId;
                });

                const criteria = new Criteria();
                criteria.setIds(mediaIds);

                const searchResult = await this.mediaRepository.search(criteria);

                this.mediaItems = mediaIds.map((mediaId) => {
                    return searchResult.get(mediaId);
                }).filter((mediaItem) => mediaItem !== null);

                this.element.config.sliderItems.value.forEach((item, i) => {
                    if (searchResult.get(item.mediaId) === null) {
                        this.onItemRemove({ id: item.mediaId }, i);
                    }
                });
            }
        },

        async onImageUpload(mediaItem) {
            const resolvedMediaItem = await this.getMediaItem(mediaItem);

            if (!resolvedMediaItem) {
                return;
            }

            if (this.replaceMediaModalIsOpen) {
                this.onMediaReplace([resolvedMediaItem]);
                return;
            }

            const sliderItems = this.element.config.sliderItems;
            if (sliderItems.source === 'default') {
                sliderItems.value = [];
                sliderItems.source = 'static';
            }

            // Check if mediaItem already exists in mediaItems
            const mediaItemExists = this.mediaItems.find((item) => {
                return item.id === resolvedMediaItem.id;
            });

            // Remove previous mediaItem if it already exists
            if (mediaItemExists) {
                this.mediaItems = this.mediaItems.filter((item) => {
                    return item.id !== resolvedMediaItem.id;
                });

                sliderItems.value = sliderItems.value.filter((item) => {
                    return item.mediaId !== resolvedMediaItem.id;
                });
            }

            sliderItems.value.push({
                mediaUrl: resolvedMediaItem.url,
                mediaId: resolvedMediaItem.id,
                url: null,
                newTab: false,
                ...cloneDeep(this.$options.mediaItemDefaults)
            });

            this.mediaItems.push(resolvedMediaItem);

            this.updateMediaDataValue();
            this.emitUpdateEl();
        },

        async getMediaItem(mediaItem) {
            if (!mediaItem?.targetId) {
                return mediaItem;
            }

            return this.mediaRepository.get(mediaItem.targetId);
        },

        onItemRemove(mediaItem, index) {
            const key = mediaItem.id;
            const { value } = this.element.config.sliderItems;

            this.element.config.sliderItems.value = value.filter(
                (item, i) => {
                    return (item.mediaId !== key || i !== index);
                },
            );

            this.mediaItems = this.mediaItems.filter(
                (item, i) => {
                    return (item.id !== key || i !== index);
                },
            );

            this.updateMediaDataValue();
            this.emitUpdateEl();
        },

        onItemDuplicate(mediaItem, index) {
            const sliderItems = this.element.config.sliderItems;

            sliderItems.value.splice(index + 1, 0, cloneDeep(sliderItems.value[index]));
            this.mediaItems.splice(index + 1, 0, this.mediaItems[index]);

            this.updateMediaDataValue();
            this.emitUpdateEl();
        },

        onItemReplace(mediaItem, index) {
            this.currentMediaItem = mediaItem;
            this.currentIndex = index;
            this.onOpenReplaceMediaModal();
        },

        onOpenReplaceMediaModal () {
            this.replaceMediaModalIsOpen = true;
        },

        onCloseReplaceMediaModal () {
            this.replaceMediaModalIsOpen = false;
        },

        onOpenReplaceMediaUploadModal() {
            this.replaceMediaUploadModalIsOpen = open;
        },

        onCloseReplaceMediaUploadModal() {
            this.replaceMediaUploadModalIsOpen = false;
        },

        onMediaReplace(mediaItems) {
            const sliderItems = this.element.config.sliderItems;
            if (sliderItems.source === 'default') {
                sliderItems.value = [];
                sliderItems.source = 'static';
            }

            mediaItems.forEach((item) => {
                this.element.config.sliderItems.value[this.currentIndex] = {
                    ...this.element.config.sliderItems.value[this.currentIndex],
                    mediaUrl: item.url,
                    mediaId: item.id,
                    url: null,
                    newTab: false,
                };
            });

            this.mediaItems[this.currentIndex] = mediaItems[0];

            this.onCloseReplaceMediaModal();
            this.updateMediaDataValue();
            this.emitUpdateEl();
        },

        onCloseMediaModal() {
            this.mediaModalIsOpen = false;
        },

        onMediaSelectionChange(mediaItems) {
            const sliderItems = this.element.config.sliderItems;
            if (sliderItems.source === 'default') {
                sliderItems.value = [];
                sliderItems.source = 'static';
            }

            mediaItems.forEach((item) => {
                this.element.config.sliderItems.value.push({
                    mediaUrl: item.url,
                    mediaId: item.id,
                    url: null,
                    newTab: false,
                    ...cloneDeep(this.$options.mediaItemDefaults)
                });
            });

            this.mediaItems.push(...mediaItems);

            this.updateMediaDataValue();
            this.emitUpdateEl();
        },

        onItemSort(dragData, dropData) {
            moveItem(this.mediaItems, dragData.position, dropData.position);
            moveItem(this.element.config.sliderItems.value, dragData.position, dropData.position);

            this.updateMediaDataValue();
            this.emitUpdateEl();
        },

        updateMediaDataValue() {
            if (this.element.config.sliderItems.value) {
                const sliderItems = cloneDeep(this.element.config.sliderItems.value);

                sliderItems.forEach((sliderItem) => {
                    this.mediaItems.forEach((mediaItem) => {
                        if (sliderItem.mediaId === mediaItem.id) {
                            sliderItem.media = mediaItem;
                        }
                    });
                });

                if (!this.element.data) {
                    this.element.data = { sliderItems };

                    return;
                }

                this.element.data.sliderItems = sliderItems;
            }
        },

        onOpenMediaModal() {
            this.mediaModalIsOpen = true;
        },

        onChangeMinHeight(value) {
            this.element.config.minHeight.value = value === null ? '' : value;

            this.$emit('element-update', this.element);
        },

        onChangeDisplayMode(value) {
            if (value === 'cover') {
                this.element.config.verticalAlign.value = null;
                this.element.config.horizontalAlign.value = null;
            }

            this.$emit('element-update', this.element);
        },

        onChangeEditorMode() {
            this.$emit('element-update', this.element);
        },

        onChangeOverlayMode() {
            this.$emit('element-update', this.element);
        },

        onChangeImageBorderRadiusMode() {
            this.$emit('element-update', this.element);
        },

        onChangeIsDecorative() {
            this.$emit('element-update', this.element);
        },

        onChangeUseFetchPriority() {
            this.$emit('element-update', this.element);
        },

        onChangeTextBorderRadiusMode() {
            this.$emit('element-update', this.element);
        },

        onChangeTextPaddingsMode() {
            this.$emit('element-update', this.element);
        },

        onChangeTextMarginsMode() {
            this.$emit('element-update', this.element);
        },

        onChangeAxisMode() {
            this.$emit('element-update', this.element);
        },

        onChangeAutoplayMode() {
            this.$emit('element-update', this.element);
        },

        onChangeElementBorderRadiusMode() {
            this.$emit('element-update', this.element);
        },

        initMultipleItems() {
            if (this.element.config.items.value > 1) {
                this.element.config.multipleItems.value = true;
            }
        },

        onChangeMultipleItems(val) {
            if (val === false) {
                this.element.config.items.value = 1;
                this.element.config.itemsXL.value = 1;
                this.element.config.itemsLG.value = 1;
                this.element.config.itemsMD.value = 1;
                this.element.config.itemsSM.value = 1;
                this.element.config.itemsXS.value = 1;
            }

            this.$emit('element-update', this.element);
        },

        onChangeEdgePadding(val) {
            if (val === false) {
                this.element.config.edgePaddingXXL.value = 0;
                this.element.config.edgePaddingXL.value = 0;
                this.element.config.edgePaddingLG.value = 0;
                this.element.config.edgePaddingMD.value = 0;
                this.element.config.edgePaddingSM.value = 0;
                this.element.config.edgePaddingXS.value = 0;
            }

            this.$emit('element-update', this.element);
        },

        onChangeItems() {
            // set defaults for already configured elements
            if (this.element.config.itemsXL.value === 0) {
                this.element.config.itemsXL.value = this.element.config.items.value;
            }

            if (this.element.config.itemsLG.value === 0) {
                this.element.config.itemsLG.value = this.element.config.items.value;
            }

            if (this.element.config.itemsMD.value === 0) {
                this.element.config.itemsMD.value = this.element.config.items.value;
            }

            this.$emit('element-update', this.element);
        },

        onTextBlur(content, index) {
            this.emitChanges(content, index);
        },

        onTextInput(content, index) {
            this.emitChanges(content, index);
        },

        emitChanges(content, index) {
            if (content !== this.element.config.sliderItems.value[index].text.value) {
                this.element.config.sliderItems.value[index].text.value = content;
                this.$emit('element-update', this.element);
            }
        },

        emitUpdateEl() {
            this.$emit('element-update', this.element);
        },
    },
});
