import template from './sw-cms-el-zen-hotspot-image.html.twig';
import './sw-cms-el-zen-hotspot-image.scss';

import { getCoverRect, normalizeHotspots } from '../../../components/zen-hotspot-editor/hotspot';

const {Component, Mixin, Filter} = Shopware;

Component.register('sw-cms-el-zen-hotspot-image', {
    template,

    emits: ['element-update'],

    mixins: [
        Mixin.getByName('cms-element'),
        Mixin.getByName('zen-cms-shadow'),
    ],

    data() {
        return {
            // area of the image inside the container in cover mode, the spots are placed on it
            coverRect: null,
        };
    },

    computed: {
        displayMode() {
            return this.element.config.displayMode.value || 'standard';
        },

        displayModeClass() {
            if (this.displayMode === 'standard') {
                return null;
            }

            return `is--${this.displayMode}`;
        },

        borderRadius() {
            if (!this.element.config.imageBorderRadius.value) {
                return null;
            }

            return `${this.element.config.imageBorderRadiusTopLeft.value} ${this.element.config.imageBorderRadiusTopRight.value} ${this.element.config.imageBorderRadiusBottomRight.value} ${this.element.config.imageBorderRadiusBottomLeft.value}`;
        },

        elemStyles() {
            let styles = {};

            styles['--zen-cms-hotspot-size'] = this.element.config.hotspotSize.value || '32px';
            styles['--zen-cms-hotspot-color'] = this.element.config.hotspotColor.value || '#ffffff';
            styles['--zen-cms-hotspot-icon-color'] = this.element.config.hotspotIconColor.value || '#212529';

            if (this.borderRadius) {
                styles['border-radius'] = this.borderRadius;
            }

            styles['min-height'] = this.displayMode === 'cover' &&
            this.element.config.minHeight.value &&
            this.element.config.minHeight.value !== 0 ? this.element.config.minHeight.value : 'auto';
            styles['align-self'] = this.element.config.verticalAlign.value || 'flex-start';

            return styles;
        },

        imgStyles() {
            let styles = {};

            if (this.displayMode === 'cover') {
                styles['object-position'] = `${this.element.config.horizontalImageAlign.value || 'center'} ${this.element.config.verticalImageAlign.value || 'center'}`;
            }

            return styles;
        },

        layerStyles() {
            if (this.displayMode !== 'cover' || !this.coverRect) {
                return null;
            }

            return {
                left: `${this.coverRect.left}px`,
                top: `${this.coverRect.top}px`,
                width: `${this.coverRect.width}px`,
                height: `${this.coverRect.height}px`,
            };
        },

        horizontalAlign() {
            return {
                'justify-content': this.element.config.horizontalAlign?.value || null,
            };
        },

        hotspots() {
            return Array.isArray(this.element.config.hotspots.value) ? this.element.config.hotspots.value : [];
        },

        hotspotIcon() {
            return this.element.config.hotspotIcon.value || 'plus';
        },

        mediaUrl() {
            const staticFallBackImage = this.assetFilter('zenitplatformhorizon/administration/static/img/cms/preview-large-1.webp');
            const elemData = this.element.data?.media;
            const elemConfig = this.element.config.media;

            if (elemConfig.source === 'default') {

                // ... on media change / delete, the elemConfig.value is empty and there is no way
                // to get the blocks default value again... so we set staticFallBackImage
                if (elemConfig.value) {
                    const fileName = elemConfig.value?.slice(elemConfig.value.lastIndexOf('/') + 1) ?? '';
                    return this.assetFilter(`/zenitplatformhorizon/administration/static/img/cms/${fileName}`);
                }

                return staticFallBackImage;
            }

            if (elemData?.id) {
                return elemData.url;
            }

            return staticFallBackImage;
        },

        assetFilter() {
            return Filter.getByName('asset');
        },

        coverDependencies() {
            return [
                this.displayMode,
                this.element.config.minHeight.value,
                this.element.config.horizontalImageAlign.value,
                this.element.config.verticalImageAlign.value,
            ].join('|');
        },
    },

    watch: {
        coverDependencies() {
            this.$nextTick(this.updateCoverRect);
        },
    },

    created() {
        this.createdComponent();
    },

    mounted() {
        this.resizeObserver = new ResizeObserver(() => this.updateCoverRect());
        this.resizeObserver.observe(this.$refs.container);
    },

    beforeUnmount() {
        this.resizeObserver?.disconnect();
    },

    methods: {
        createdComponent() {
            this.initElementConfig('zen-hotspot-image');
            this.initElementData('zen-hotspot-image');

            if (!Array.isArray(this.element.config.hotspots.value)) {
                this.element.config.hotspots.value = [];
            }

            normalizeHotspots(this.element.config.hotspots.value);
        },

        updateCoverRect() {
            const container = this.$refs.container;
            const image = this.$refs.image;

            if (this.displayMode !== 'cover' || !container || !image) {
                this.coverRect = null;

                return;
            }

            this.coverRect = getCoverRect(
                container.clientWidth,
                container.clientHeight,
                image.naturalWidth,
                image.naturalHeight,
                this.element.config.horizontalImageAlign.value,
                this.element.config.verticalImageAlign.value,
            );
        },
    },
});
