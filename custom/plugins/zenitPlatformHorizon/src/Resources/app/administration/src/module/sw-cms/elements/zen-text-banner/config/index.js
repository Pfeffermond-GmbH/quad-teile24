import template from './sw-cms-el-config-zen-text-banner.html.twig';
import './sw-cms-el-config-zen-text-banner.scss';

const {Component, Mixin, Filter} = Shopware;
const { createTextEditorDataMappingButton } = Component.getComponentHelper();

Component.register('sw-cms-el-config-zen-text-banner', {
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
        };
    },

    computed: {
        tabItems() {
            return [
                { label: this.$t('sw-cms.elements.zenTextBanner.config.tab.content'), name: 'content' },
                { label: this.$t('sw-cms.elements.zenTextBanner.config.tab.contentSettings'), name: 'contentSettings' },
                { label: this.$t('sw-cms.elements.zenTextBanner.config.tab.basicSettings'), name: 'basicSettings' },
            ];
        },

        defaultTabItem() {
            return this.tabItems[0].name;
        },

        mediaRepository() {
            return this.repositoryFactory.create('media');
        },

        uploadTag() {
            return `cms-element-media-config-${this.element.id}`;
        },

        previewSource() {
            if (this.element?.data?.media?.id) {
                return this.element.data.media;
            }

            return this.element.config.media.value;
        },

        onOutSelected() {
            const substring = '-out';
            return !!this.element.config.animationIn.value.includes(substring);
        },

        onInSelected() {
            const substring = '-in';
            return !!this.element.config.animationIn.value.includes(substring);
        },

        assetFilter() {
            return Filter.getByName('asset');
        },

        lazyLoadingOptions() {
            return [
                { value: 'inherit', label: this.$t('sw-cms.elements.zenTextBanner.config.settings.options.inherit') },
                { value: 'lazy', label: 'lazy' },
                { value: 'eager', label: 'eager' },
            ];
        },

        animationInOptions() {
            return [
                { value: 'none', label: this.$t('sw-cms.elements.zenTextBanner.config.settings.options.none') },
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
                { value: 'none', disabled: this.onOutSelected, label: this.$t('sw-cms.elements.zenTextBanner.config.settings.options.none') },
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

        horizontalContentAlignOptions() {
            return [
                { value: 'flex-start', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignStart') },
                { value: 'center', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignCenter') },
                { value: 'flex-end', label: this.$t('sw-cms.elements.general.config.label.horizontalAlignEnd') },
            ];
        },

        verticalContentAlignOptions() {
            return [
                { value: 'flex-start', label: this.$t('sw-cms.elements.general.config.label.verticalAlignTop') },
                { value: 'center', label: this.$t('sw-cms.elements.general.config.label.verticalAlignCenter') },
                { value: 'flex-end', label: this.$t('sw-cms.elements.general.config.label.verticalAlignBottom') },
            ];
        },

        displayModeOptions() {
            return [
                { value: 'standard', label: this.$t('sw-cms.elements.general.config.label.displayModeStandard') },
                { value: 'stretch', label: this.$t('sw-cms.elements.general.config.label.displayModeStretch') },
                { value: 'cover', label: this.$t('sw-cms.elements.general.config.label.displayModeCover') },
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

        imageHoverOptions() {
            return [
                { value: 'none', label: this.$t('sw-cms.elements.zenTextBanner.config.settings.options.none') },
                { value: 'zoom', label: this.$t('sw-cms.elements.zenTextBanner.config.settings.options.imageZoom') },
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
    },

    mounted() {
        // Set first item as active
        this.activeTabItem = this.tabItems[0].name;
    },

    methods: {
        createdComponent() {
            this.initElementConfig('zen-text-banner');
        },

        setActiveTabItem(item) {
            this.$emit('new-item-active', item);
            this.activeTabItem = item;
        },

        async onImageUpload({ targetId }) {
            const mediaEntity = await this.mediaRepository.get(targetId);

            this.element.config.media.value = mediaEntity.id;
            this.element.config.media.source = 'static';

            this.updateElementData(mediaEntity);

            this.$emit('element-update', this.element);
        },

        onImageRemove() {
            this.element.config.media.value = null;

            this.updateElementData();

            this.$emit('element-update', this.element);
        },

        onCloseModal() {
            this.mediaModalIsOpen = false;
        },

        onSelectionChanges(mediaEntity) {
            const media = mediaEntity[0];
            this.element.config.media.value = media.id;
            this.element.config.media.source = 'static';

            this.updateElementData(media);

            this.$emit('element-update', this.element);
        },

        updateElementData(media = null) {
            const mediaId = media === null ? null : media.id;
            if (!this.element.data) {
                this.element.data = { mediaId, media };
            } else {
                this.element.data.mediaId = mediaId;
                this.element.data.media = media;
            }
        },

        onChangeEditorMode() {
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

        onOpenMediaModal() {
            this.mediaModalIsOpen = true;
        },

        onBlurText(content) {
            this.emitChangesText(content);
        },

        onInputText(content) {
            this.emitChangesText(content);
        },

        emitChangesText(content) {
            if (content !== this.element.config.text.value) {
                this.element.config.text.value = content;
                this.$emit('element-update', this.element);
            }
        },

        onChangeIsDecorative(value) {
            this.element.config.isDecorative.value = value;

            this.$emit('element-update', this.element);
        },

        onChangeUseFetchPriority(value) {
            this.element.config.useFetchPriority.value = value;

            this.$emit('element-update', this.element);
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

        onChangeOverlayMode() {
            this.$emit('element-update', this.element);
        },

        onChangeContentBorderRadiusMode() {
            this.$emit('element-update', this.element);
        },

        onChangeImageBorderRadiusMode() {
            this.$emit('element-update', this.element);
        },

        onChangeContentPaddingsMode() {
            this.$emit('element-update', this.element);
        },

        onChangeContentMarginsMode() {
            this.$emit('element-update', this.element);
        },
    },
});