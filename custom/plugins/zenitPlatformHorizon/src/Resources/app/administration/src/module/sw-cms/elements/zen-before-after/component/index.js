import template from './sw-cms-el-zen-before-after.html.twig';
import './sw-cms-el-zen-before-after.scss';

const {Component, Mixin, Filter} = Shopware;

Component.register('sw-cms-el-zen-before-after', {
    template,

    emits: ['element-update'],

    mixins: [
        Mixin.getByName('cms-element'),
        Mixin.getByName('zen-cms-shadow'),
    ],

    computed: {
        displayModeClass() {
            if (this.element.config.displayMode.value === 'standard') {
                return null;
            }

            return `is--${this.element.config.displayMode.value}`;
        },

        elemClasses() {
            return [
                this.displayModeClass,
                `is--labels-${this.element.config.labelPosition.value || 'bottom'}`,
                {
                    'has--control-shadow': this.element.config.controlShadow.value,
                    'has--circle': this.element.config.addCircle.value,
                    'has--circle-blur': this.element.config.addCircle.value && this.element.config.addCircleBlur.value,
                },
            ];
        },

        borderRadius() {
            if (!this.element.config.imageBorderRadius.value) {
                return null;
            }

            return `${this.element.config.imageBorderRadiusTopLeft.value} ${this.element.config.imageBorderRadiusTopRight.value} ${this.element.config.imageBorderRadiusBottomRight.value} ${this.element.config.imageBorderRadiusBottomLeft.value}`;
        },

        startingPoint() {
            const startingPoint = parseInt(this.element.config.startingPoint.value, 10);

            return Number.isNaN(startingPoint) ? 50 : Math.min(100, Math.max(0, startingPoint));
        },

        elemStyles() {
            let styles = {};

            styles['--zen-cms-before-after-position'] = `${this.startingPoint}%`;
            styles['--zen-cms-before-after-control-color'] = this.element.config.controlColor.value || '#ffffff';
            styles['--zen-cms-before-after-label-color'] = this.element.config.labelColor.value || null;
            styles['--zen-cms-before-after-label-background'] = this.element.config.labelBackgroundColor.value || null;
            styles['--zen-cms-before-after-label-blur'] = this.element.config.labelBackgroundBlur.value || null;

            if (this.borderRadius) {
                styles['border-radius'] = this.borderRadius;
            }

            styles['min-height'] = this.element.config.displayMode.value === 'cover' &&
            this.element.config.minHeight.value &&
            this.element.config.minHeight.value !== 0 ? this.element.config.minHeight.value : 'auto';
            styles['align-self'] = this.element.config.verticalAlign.value || 'flex-start';

            return styles;
        },

        imgStyles() {
            let styles = {};

            if (this.element.config.displayMode.value === 'cover') {
                styles['object-position'] = `${this.element.config.horizontalImageAlign.value || 'center'} ${this.element.config.verticalImageAlign.value || 'center'}`;
            }

            return styles;
        },

        horizontalAlign() {
            return {
                'justify-content': this.element.config.horizontalAlign?.value || null,
            };
        },

        labelBefore() {
            return this.element.config.labelBefore.value || this.$t('sw-cms.elements.zenBeforeAfter.config.content.placeholder.labelBefore');
        },

        labelAfter() {
            return this.element.config.labelAfter.value || this.$t('sw-cms.elements.zenBeforeAfter.config.content.placeholder.labelAfter');
        },

        mediaBeforeUrl() {
            return this.getMediaUrl('mediaBefore', 'preview-large-1.webp');
        },

        mediaAfterUrl() {
            return this.getMediaUrl('mediaAfter', 'preview-large-5.webp');
        },

        assetFilter() {
            return Filter.getByName('asset');
        },
    },

    created() {
        this.createdComponent();
    },

    methods: {
        createdComponent() {
            this.initElementConfig('zen-before-after');
            this.initElementData('zen-before-after');
        },

        getMediaUrl(field, fallbackFileName) {
            const staticFallBackImage = this.assetFilter(`zenitplatformhorizon/administration/static/img/cms/${fallbackFileName}`);
            const elemData = this.element.data?.[field];
            const elemConfig = this.element.config[field];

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
    },
});
