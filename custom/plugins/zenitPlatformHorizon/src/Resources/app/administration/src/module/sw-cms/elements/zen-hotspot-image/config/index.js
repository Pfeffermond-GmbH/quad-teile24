import template from './sw-cms-el-config-zen-hotspot-image.html.twig';
import './sw-cms-el-config-zen-hotspot-image.scss';

import { normalizeHotspots } from '../../../components/zen-hotspot-editor/hotspot';

const {Component, Mixin, Filter} = Shopware;

Component.register('sw-cms-el-config-zen-hotspot-image', {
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
        };
    },

    computed: {
        tabItems() {
            return [
                { label: this.$t('sw-cms.elements.zenHotspotImage.config.tab.content'), name: 'content' },
                { label: this.$t('sw-cms.elements.zenHotspotImage.config.tab.hotspots'), name: 'hotspots' },
                { label: this.$t('sw-cms.elements.zenHotspotImage.config.tab.marker'), name: 'marker' },
                { label: this.$t('sw-cms.elements.zenHotspotImage.config.tab.settings'), name: 'settings' },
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

        assetFilter() {
            return Filter.getByName('asset');
        },

        // the image the hotspots are placed on, the default image of the block is used as well
        mediaUrl() {
            const elemData = this.element.data?.media;
            const elemConfig = this.element.config.media;

            if (elemConfig.source === 'default' && elemConfig.value) {
                const fileName = elemConfig.value.slice(elemConfig.value.lastIndexOf('/') + 1);

                return this.assetFilter(`/zenitplatformhorizon/administration/static/img/cms/${fileName}`);
            }

            if (elemData?.id && elemData.url) {
                return elemData.url;
            }

            return null;
        },

        hotspots() {
            return this.element.config.hotspots.value;
        },

        lazyLoadingOptions() {
            return [
                { value: 'inherit', label: this.$t('sw-cms.elements.zenHotspotImage.config.options.inherit') },
                { value: 'lazy', label: 'lazy' },
                { value: 'eager', label: 'eager' },
            ];
        },

        hotspotIconOptions() {
            return [
                { value: 'plus', label: this.$t('sw-cms.elements.zenHotspotImage.config.options.iconPlus') },
                { value: 'dot', label: this.$t('sw-cms.elements.zenHotspotImage.config.options.iconDot') },
                { value: 'number', label: this.$t('sw-cms.elements.zenHotspotImage.config.options.iconNumber') },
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
    },

    created() {
        this.createdComponent();
    },

    mounted() {
        this.activeTabItem = this.defaultTabItem;
    },

    methods: {
        createdComponent() {
            this.initElementConfig('zen-hotspot-image');

            // the hotspot list is the only array based config value and must never be undefined
            if (!Array.isArray(this.element.config.hotspots.value)) {
                this.element.config.hotspots.value = [];
            }

            normalizeHotspots(this.element.config.hotspots.value);
        },

        setActiveTabItem(item) {
            this.$emit('new-item-active', item);
            this.activeTabItem = item;
        },

        onChangeHotspots() {
            this.$emit('element-update', this.element);
        },

        async onImageUpload({ targetId }) {
            const mediaEntity = await this.mediaRepository.get(targetId);

            this.setMedia(mediaEntity);
        },

        onImageRemove() {
            this.element.config.media.value = null;

            this.updateElementData();

            this.$emit('element-update', this.element);
        },

        onOpenMediaModal() {
            this.mediaModalIsOpen = true;
        },

        onCloseModal() {
            this.mediaModalIsOpen = false;
        },

        onSelectionChanges(mediaEntity) {
            this.setMedia(mediaEntity[0]);
        },

        setMedia(media) {
            if (!media) {
                return;
            }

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

        onChangeSwitch() {
            this.$emit('element-update', this.element);
        },
    },
});
