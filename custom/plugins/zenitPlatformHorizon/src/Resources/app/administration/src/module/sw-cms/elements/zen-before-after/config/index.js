import template from './sw-cms-el-config-zen-before-after.html.twig';
import './sw-cms-el-config-zen-before-after.scss';

const {Component, Mixin} = Shopware;

Component.register('sw-cms-el-config-zen-before-after', {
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
            mediaModalField: null,
        };
    },

    computed: {
        tabItems() {
            return [
                { label: this.$t('sw-cms.elements.zenBeforeAfter.config.tab.content'), name: 'content' },
                { label: this.$t('sw-cms.elements.zenBeforeAfter.config.tab.control'), name: 'control' },
                { label: this.$t('sw-cms.elements.zenBeforeAfter.config.tab.settings'), name: 'settings' },
            ];
        },

        defaultTabItem() {
            return this.tabItems[0].name;
        },

        mediaRepository() {
            return this.repositoryFactory.create('media');
        },

        mediaFields() {
            return [
                { name: 'mediaBefore', label: this.$t('sw-cms.elements.zenBeforeAfter.config.content.label.mediaBefore') },
                { name: 'mediaAfter', label: this.$t('sw-cms.elements.zenBeforeAfter.config.content.label.mediaAfter') },
            ];
        },

        lazyLoadingOptions() {
            return [
                { value: 'inherit', label: this.$t('sw-cms.elements.zenBeforeAfter.config.options.inherit') },
                { value: 'lazy', label: 'lazy' },
                { value: 'eager', label: 'eager' },
            ];
        },

        labelPositionOptions() {
            return [
                { value: 'top', label: this.$t('sw-cms.elements.zenBeforeAfter.config.options.labelPositionTop') },
                { value: 'bottom', label: this.$t('sw-cms.elements.zenBeforeAfter.config.options.labelPositionBottom') },
            ];
        },

        labelVisibilityOptions() {
            return [
                { value: 'always', label: this.$t('sw-cms.elements.zenBeforeAfter.config.options.labelVisibilityAlways') },
                { value: 'hover-show', label: this.$t('sw-cms.elements.zenBeforeAfter.config.options.labelVisibilityHoverShow') },
                { value: 'hover-hide', label: this.$t('sw-cms.elements.zenBeforeAfter.config.options.labelVisibilityHoverHide') },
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
        // Set first item as active
        this.activeTabItem = this.tabItems[0].name;
    },

    methods: {
        createdComponent() {
            this.initElementConfig('zen-before-after');
        },

        setActiveTabItem(item) {
            this.$emit('new-item-active', item);
            this.activeTabItem = item;
        },

        uploadTag(field) {
            return `cms-element-media-config-${this.element.id}-${field}`;
        },

        previewSource(field) {
            if (this.element?.data?.[field]?.id) {
                return this.element.data[field];
            }

            return this.element.config[field].value;
        },

        async onImageUpload(field, { targetId }) {
            const mediaEntity = await this.mediaRepository.get(targetId);

            this.setMedia(field, mediaEntity);
        },

        onImageRemove(field) {
            this.element.config[field].value = null;

            this.updateElementData(field);

            this.$emit('element-update', this.element);
        },

        onOpenMediaModal(field) {
            this.mediaModalField = field;
            this.mediaModalIsOpen = true;
        },

        onCloseModal() {
            this.mediaModalIsOpen = false;
            this.mediaModalField = null;
        },

        onSelectionChanges(mediaEntity) {
            this.setMedia(this.mediaModalField, mediaEntity[0]);
        },

        setMedia(field, media) {
            if (!field || !media) {
                return;
            }

            this.element.config[field].value = media.id;
            this.element.config[field].source = 'static';

            this.updateElementData(field, media);

            this.$emit('element-update', this.element);
        },

        updateElementData(field, media = null) {
            const mediaId = media === null ? null : media.id;

            if (!this.element.data) {
                this.element.data = {};
            }

            this.element.data[`${field}Id`] = mediaId;
            this.element.data[field] = media;
        },

        onChangeStartingPoint(value) {
            const startingPoint = parseInt(value, 10);

            this.element.config.startingPoint.value = Number.isNaN(startingPoint) ? 50 : Math.min(100, Math.max(0, startingPoint));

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

        onChangeSwitch() {
            this.$emit('element-update', this.element);
        },
    },
});
