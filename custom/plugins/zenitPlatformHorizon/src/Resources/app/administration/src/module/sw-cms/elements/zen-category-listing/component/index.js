import template from './sw-cms-el-zen-category-listing.html.twig';
import './sw-cms-el-zen-category-listing.scss';

const {Component, Mixin, Filter, Store} = Shopware;

Component.register('sw-cms-el-zen-category-listing', {
    template,

    emits: ['element-update'],

    mixins: [
        Mixin.getByName('cms-element'),
        Mixin.getByName('zen-cms-shadow'),
    ],

    data() {
        return {
            previewImages: [
                '/zenitplatformhorizon/administration/static/img/cms/preview-large-1.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview-large-2.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview-large-3.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview-large-4.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview-large-5.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview-large-6.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview-large-7.webp',
                '/zenitplatformhorizon/administration/static/img/cms/preview-large-8.webp'
            ]
        }
    },

    computed: {
        hasImage() {
          return this.element.config.layout.value === 'image' || this.element.config.layout.value === 'imageText'
        },

        hasText() {
            return this.element.config.layout.value === 'text' || this.element.config.layout.value === 'imageText'
        },

        isNextToImage() {
            return this.element.config.textPosition.value === 'next-to-image'
        },

        isColumnReverse() {
            return this.isNextToImage && this.element.config.textHorizontalAlign.value === 'center' && this.element.config.textVerticalAlign.value === 'flex-start'
        },

        isColumn() {
            return this.isNextToImage && this.element.config.textHorizontalAlign.value === 'center' && this.element.config.textVerticalAlign.value === 'flex-end'
        },

        isRowReverse() {
            return this.isNextToImage && this.element.config.textHorizontalAlign.value === 'flex-start'
        },

        isRow() {
            return this.isNextToImage && this.element.config.textHorizontalAlign.value === 'flex-end'
        },

        displayModeClass() {
            if (this.element.config.displayMode.value === 'standard' || !this.hasImage) {
                return null;
            }

            return `is--${this.element.config.displayMode.value}`;
        },

        textPositionClass() {
            if (!this.hasText) return null;

            return `is--text-${this.element.config.textPosition.value}`;
        },

        maxItems() {
            const value = this.element.config.itemsXXL.value;
            return Number.isInteger(value) ? value * 2 : Math.floor(value) * 2;
        },

        gridStyles() {
            let styles = {};

            if (this.getCurrentDeviceView() === 'desktop') {
                const itemsXXL = Math.round(this.element.config.itemsXXL.value);
                styles['grid-template-columns'] = `repeat(${itemsXXL}, 1fr)`;
            } else if (this.getCurrentDeviceView() === 'tablet-landscape') {
                const itemsLG = Math.round(this.element.config.itemsLG.value);
                styles['grid-template-columns'] = `repeat(${itemsLG}, 1fr)`;
            } else if (this.getCurrentDeviceView() === 'mobile') {
                const itemsXS = Math.round(this.element.config.itemsXS.value);
                styles['grid-template-columns'] = `repeat(${itemsXS}, 1fr)`;
            }

            styles['gap'] = this.element.config.gutter.value;

            return styles;
        },

        elemStyles() {
            let styles = {};

            styles['background-color'] = this.element.config.elementBackgroundColor.value ? this.element.config.elementBackgroundColor.value : 'transparent';

            if (this.element.config.elementBorder.value) {
                styles['border'] = `${this.element.config.elementBorderWidth.value} ${this.element.config.elementBorderStyle.value} ${this.element.config.elementBorderColor.value}`;
            }

            if (this.element.config.elementPaddings.value) {
                styles.padding = `${this.element.config.elementPaddingTop.value} ${this.element.config.elementPaddingRight.value} ${this.element.config.elementPaddingBottom.value} ${this.element.config.elementPaddingLeft.value}`;
            }

            if (this.element.config.elementBorderRadius.value) {
                styles['border-radius'] = `${this.element.config.elementBorderRadiusTopLeft.value} ${this.element.config.elementBorderRadiusTopRight.value} ${this.element.config.elementBorderRadiusBottomRight.value} ${this.element.config.elementBorderRadiusBottomLeft.value}`;
            }

            if (this.hasImage) {
                if (!this.element.config.elementPaddings.value) {
                    if (this.element.config.imageBorderRadius.value) {
                        styles['border-radius'] = `${this.element.config.imageBorderRadiusTopLeft.value} ${this.element.config.imageBorderRadiusTopRight.value} ${this.element.config.imageBorderRadiusBottomRight.value} ${this.element.config.imageBorderRadiusBottomLeft.value}`;
                    }
                }
            }

            return styles;
        },

        innerStyles() {
            let styles = {};

            if (this.isColumnReverse) {
                styles['flex-direction'] = 'column-reverse';
            } else if (this.isColumn) {
                styles['flex-direction'] = 'column';
            } else if (this.isRowReverse) {
                styles['flex-direction'] = 'row-reverse';
            } else if (this.isRow) {
                styles['flex-direction'] = 'row';
            }

            return styles;
        },

        imgContainerStyles() {
            let styles = {};

            if (this.hasImage) {
                styles['min-height'] = this.element.config.minHeight.value && this.element.config.minHeight.value !== 0 ? this.element.config.minHeight.value : 'auto';
            }

            if (this.isRow || this.isRowReverse) {
                styles['flex'] = '1 1 auto'
            }

            return styles;
        },

        imgStyles() {
            let styles = {};

            if (!this.hasImage) return null;

            if (this.element.config.imageBorderRadius.value) {
                styles['border-radius'] = `${this.element.config.imageBorderRadiusTopLeft.value} ${this.element.config.imageBorderRadiusTopRight.value} ${this.element.config.imageBorderRadiusBottomRight.value} ${this.element.config.imageBorderRadiusBottomLeft.value}`;
            }

            if (this.element.config.displayMode.value === 'cover') {
                styles['object-position'] = `${this.element.config.imageHorizontalAlign.value || 'center'} ${this.element.config.imageVerticalAlign.value || 'center'}`;
            }

            return styles;
        },

        overlayStyles() {
            let styles = {};

            if (!this.hasImage) return null;

            if (this.element.config.overlay.value) {
                const color = this.element.config.overlayColor.value ? this.element.config.overlayColor.value : 'transparent';
                const angle = this.element.config.gradientAngle.value ? this.element.config.gradientAngle.value : 'to top';

                styles['background'] = color;
                styles['opacity'] = this.element.config.overlayOpacity.value ? this.element.config.overlayOpacity.value : '0%';

                if (this.element.config.gradientOverlay.value) {
                    styles['background'] = `linear-gradient(${angle}, ${color}, transparent)`;
                }
            }

            if (this.element.config.imageBorderRadius.value) {
                styles['border-radius'] = `${this.element.config.imageBorderRadiusTopLeft.value} ${this.element.config.imageBorderRadiusTopRight.value} ${this.element.config.imageBorderRadiusBottomRight.value} ${this.element.config.imageBorderRadiusBottomLeft.value}`;
            }

            return styles;
        },

        labelContainerStyles() {
            let styles = {};

            if (this.isRow || this.isRowReverse) {
                if (this.element.config.textMinWidth.value && this.element.config.textMaxWidth.value) {
                    styles.width = `clamp( ${this.element.config.textMinWidth.value}, 50%, ${this.element.config.textMaxWidth.value} )`;
                } else {
                    styles.width = this.element.config.textMinWidth.value || null;
                    styles['max-width'] = this.element.config.textMaxWidth.value || null;
                }

                if (this.element.config.textMargins.value) {
                    styles.margin = `${this.element.config.textMarginTop.value} ${this.element.config.textMarginRight.value} ${this.element.config.textMarginBottom.value} ${this.element.config.textMarginLeft.value}`;
                }
            }

            if (this.element.config.textPosition.value !== 'next-to-image' && this.hasImage) {
                styles['min-height'] = this.element.config.minHeight.value &&
                this.element.config.minHeight.value !== 0 ? this.element.config.minHeight.value : 'auto';
            }

            styles['align-items'] = this.element.config.textVerticalAlign.value || null;
            styles['justify-content'] = this.element.config.textHorizontalAlign.value || null;

            if (this.element.config.textMinWidth.value || this.element.config.textMaxWidth.value) {
                styles['flex'] = '0 0 auto'
            }

            return styles;
        },

        labelStyles() {
            let styles = {};

            styles['--zen-font-size-max'] = this.element.config.fontSize.value ? this.element.config.fontSize.value : '16px';
            styles['text-align'] = this.element.config.textAlign.value ? this.element.config.textAlign.value : 'center';
            styles['font-weight'] = this.element.config.fontWeight.value ? this.element.config.fontWeight.value : '400';
            styles.color = this.element.config.textColor.value || null;
            styles['background-color'] = this.element.config.textBackgroundColor.value || null;
            styles['-webkit-backdrop-filter'] = `blur(${this.element.config.textBackgroundBlur.value || null})`;
            styles['backdrop-filter'] = `blur(${this.element.config.textBackgroundBlur.value || null})`;

            if (!(this.isRow || this.isRowReverse)) {
                if (this.element.config.textMinWidth.value && this.element.config.textMaxWidth.value) {
                    styles.width = `clamp( ${this.element.config.textMinWidth.value}, 50%, ${this.element.config.textMaxWidth.value} )`;
                } else {
                    styles.width = this.element.config.textMinWidth.value || null;
                    styles['max-width'] = this.element.config.textMaxWidth.value || null;
                }

                if (this.element.config.textMargins.value) {
                    styles.margin = `${this.element.config.textMarginTop.value} ${this.element.config.textMarginRight.value} ${this.element.config.textMarginBottom.value} ${this.element.config.textMarginLeft.value}`;
                }
            }

            if (this.element.config.textPaddings.value) {
                styles.padding = `${this.element.config.textPaddingTop.value} ${this.element.config.textPaddingRight.value} ${this.element.config.textPaddingBottom.value} ${this.element.config.textPaddingLeft.value}`;
            }

            if (this.element.config.textBorderRadius.value) {
                styles['border-radius'] = `${this.element.config.textBorderRadiusTopLeft.value} ${this.element.config.textBorderRadiusTopRight.value} ${this.element.config.textBorderRadiusBottomRight.value} ${this.element.config.textBorderRadiusBottomLeft.value}`;
            }

            if ((this.isRow || this.isRowReverse) && (this.element.config.textMinWidth.value || this.element.config.textMaxWidth.value)) {
                styles.width = '100%'
            }

            return styles;
        },

        assetFilter() {
            return Filter.getByName('asset');
        },
    },

    created() {
        this.createdComponent();
        this.shuffleImages();
    },

    methods: {
        createdComponent() {
            this.initElementConfig('zen-category-listing');
            this.initElementData('zen-category-listing');
        },

        getCurrentDeviceView() {
            return Store.get('cmsPage').currentCmsDeviceView;
        },

        shuffleImages() {
            let array = this.previewImages.slice();
            for (let i = array.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [array[i], array[j]] = [array[j], array[i]];
            }
            this.shuffledImages = array;
        },

        getImageSrc(index) {
            const totalImages = this.previewImages.length;
            if (index < totalImages) {
                return this.previewImages[index];
            } else {
                const shuffledIndex = (index - totalImages) % this.shuffledImages.length;
                return this.shuffledImages[shuffledIndex];
            }
        }
    },
});