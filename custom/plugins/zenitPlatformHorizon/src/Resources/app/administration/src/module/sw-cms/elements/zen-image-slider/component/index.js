import template from './sw-cms-el-zen-image-slider.html.twig';
import './sw-cms-el-zen-image-slider.scss';

const { Component, Mixin, Filter } = Shopware;
const { createTextEditorDataMappingButton } = Component.getComponentHelper();

Component.register('sw-cms-el-zen-image-slider', {
    template,

    inject: ['feature'],

    mixins: [
        Mixin.getByName('cms-element'),
        Mixin.getByName('cms-state'),
        Mixin.getByName('zen-cms-shadow'),
    ],

    data() {
        return {
            columnCount: 7,
            columnWidth: 90,
            sliderPos: 0,
            imgPath: '/zenitplatformhorizon/administration/static/img/cms/preview-large-2.webp',
            mediaUrl: '',
            mediaType: 'IMAGE',
            fallbackType: 'IMAGE',
            imgText: '',
            currentItem: 0,
        };
    },

    computed: {
        gridAutoRows() {
            return `grid-auto-rows: ${this.columnWidth}`;
        },

        uploadTag() {
            return `cms-element-media-config-${this.element.id}`;
        },

        sliderItems() {
            const sliderItemsConfig = this.element?.config?.sliderItems;
            const sliderItemsData = this.element?.data?.sliderItems;

            if (sliderItemsConfig?.source === 'mapped') {
                return this.getDemoValue(sliderItemsConfig.value) || [];
            }

            if (sliderItemsData?.length > 0) {
                return sliderItemsData;
            }

            return [];
        },

        displayModeClass() {
            if (this.element.config.displayMode.value === 'standard') {
                return null;
            }

            return `is--${this.element.config.displayMode.value}`;
        },

        outsideNavArrows() {
            if (this.element.config.navigationArrows.value === 'outside') {
                return 'has--outside-arrows';
            }

            return null;
        },

        outsideNavDots() {
            if (this.element.config.navigationDots.value === 'outside') {
                return 'has--outside-dots';
            }

            return null;
        },

        navDotsClass() {
            if (this.element.config.navigationDots.value) {
                return `is--dot-${this.element.config.navigationDots.value}`;
            }

            return null;
        },

        navArrowsClass() {
            if (this.element.config.navigationArrows.value) {
                return `is--nav-${this.element.config.navigationArrows.value}`;
            }

            return null;
        },

        assetFilter() {
            return Filter.getByName('asset');
        },

        imageSliderStyles() {
            let styles = {};

            if (this.element.config.multipleItems.value) {
                styles['gap'] = this.element.config.gutter.value + 'px';
                styles['flex-direction'] =  this.element.config.axis.value === 'horizontal' ? 'row' : 'column';
            }

            return styles;
        },

        elemStyles() {
            let styles = {};

            if (this.element.config.elementBorderRadius.value) {
                styles['border-radius'] = `${this.element.config.elementBorderRadiusTopLeft.value} ${this.element.config.elementBorderRadiusTopRight.value} ${this.element.config.elementBorderRadiusBottomRight.value} ${this.element.config.elementBorderRadiusBottomLeft.value}`;
            }

            styles['align-self'] = this.element.config.verticalAlign.value || 'flex-start';

            return styles;
        },

        itemBorderRadiusStyles() {
            let styles = {};

            if (this.element.config.sliderItems.value) {
                for (let i = 0; i < this.element.config.sliderItems.value.length; i++) {
                    if (this.element.config.sliderItems.value[i].imageBorderRadius) {
                        styles[i] = {
                            'border-radius': `${this.element.config.sliderItems.value[i].imageBorderRadiusTopLeft} ${this.element.config.sliderItems.value[i].imageBorderRadiusTopRight} ${this.element.config.sliderItems.value[i].imageBorderRadiusBottomRight} ${this.element.config.sliderItems.value[i].imageBorderRadiusBottomLeft}`
                        }
                    }
                }
            }

            return styles;
        },

        overlayStyles() {
            let styles = {};
            let overlayStyles = {};
            let imageBorderRadiusStyles = {};

            if (this.element.config.sliderItems.value) {
                for (let i = 0; i < this.element.config.sliderItems.value.length; i++) {
                    if (this.element.config.sliderItems.value[i].overlay) {
                        overlayStyles[i] = {
                            'background': this.element.config.sliderItems.value[i].overlayColor ? this.element.config.sliderItems.value[i].overlayColor : 'transparent',
                            'opacity': this.element.config.sliderItems.value[i].overlayOpacity ? this.element.config.sliderItems.value[i].overlayOpacity : '0%'
                        }
                        styles[i] = {...styles[i], ...overlayStyles[i]};
                    }

                    if (this.element.config.sliderItems.value[i].imageBorderRadius) {
                        imageBorderRadiusStyles[i] = {
                            'border-radius': `${this.element.config.sliderItems.value[i].imageBorderRadiusTopLeft} ${this.element.config.sliderItems.value[i].imageBorderRadiusTopRight} ${this.element.config.sliderItems.value[i].imageBorderRadiusBottomRight} ${this.element.config.sliderItems.value[i].imageBorderRadiusBottomLeft}`
                        }
                        styles[i] = {...styles[i], ...imageBorderRadiusStyles[i]};
                    }
                }
            }

            return styles;
        },

        imageWidthStyles() {
            let styles = {};

            if (this.element.config.displayMode.value !== 'cover') {
                // needed to position the media correctly later
                styles['width'] = '100%';
            }

            return styles;
        },

        imageMinHeightStyles() {
            let styles = {};

            styles['min-height'] = this.element.config.displayMode.value === 'cover' &&
            this.element.config.minHeight.value !== 0 ? this.element.config.minHeight.value : 'auto';

            return styles;
        },

        imageStyles() {
            let styles = {};
            let alignmentStyles = {};
            let imageBorderRadiusStyles = {};

            if (this.element.config.sliderItems.value) {
                for (let i = 0; i < this.element.config.sliderItems.value.length; i++) {
                    if (this.element.config.displayMode.value === 'cover') {
                        alignmentStyles[i] = {
                            'object-position': `${this.element.config.sliderItems.value[i].horizontalImageAlign || 'center'} ${this.element.config.sliderItems.value[i].verticalImageAlign || 'center'}`
                        }
                        styles[i] = {...styles[i], ...alignmentStyles[i]};
                    } else {
                        // using margin instead of display flex and alignment because every slide could have its own alignment in the media container
                        alignmentStyles[i] = {
                            'width': 'auto',
                            'height': 'auto',
                            'max-width': '100%',
                            ...(
                                {
                                    'left':  { 'margin-right': 'auto' },
                                    'right': { 'margin-left': 'auto' },
                                    'center': { 'margin-inline': 'auto' }
                                }[this.element.config.sliderItems.value[i].horizontalImageAlign] || {}
                            ),
                            ...(
                                {
                                    'top':    { 'margin-bottom': 'auto' },
                                    'bottom': { 'margin-top': 'auto' },
                                    'center': { 'margin-block': 'auto' }
                                }[this.element.config.sliderItems.value[i].verticalImageAlign] || {}
                            )
                        }
                        styles[i] = {...styles[i], ...alignmentStyles[i]};
                    }

                    if (this.element.config.sliderItems.value[i].imageBorderRadius) {
                        imageBorderRadiusStyles[i] = {
                            'border-radius': `${this.element.config.sliderItems.value[i].imageBorderRadiusTopLeft} ${this.element.config.sliderItems.value[i].imageBorderRadiusTopRight} ${this.element.config.sliderItems.value[i].imageBorderRadiusBottomRight} ${this.element.config.sliderItems.value[i].imageBorderRadiusBottomLeft}`
                        }
                        styles[i] = {...styles[i], ...imageBorderRadiusStyles[i]};
                    }
                }
            }

            return styles;
        },

        contentContainerStyles() {
            let styles = {};

            if (this.element.config.sliderItems.value) {
                for (let i = 0; i < this.element.config.sliderItems.value.length; i++) {
                    styles[i] = {
                        'align-items': this.element.config.sliderItems.value[i].verticalTextAlign || null,
                        'justify-content': this.element.config.sliderItems.value[i].horizontalTextAlign || null
                    }
                }
            }

            return styles;
        },

        editorClasses() {
            let classes = {};

            for (let i = 0; i < this.element.config.sliderItems.value.length; i++) {
                classes[i] = [];
                if (this.element.config.sliderItems.value[i].headlineScale) {
                    classes[i].push('is--heading-lg');
                }
                if (this.element.config.sliderItems.value[i].textScale) {
                    classes[i].push('is--text-lg');
                }
            }

            return classes;
        },

        textStyles() {
            let styles = {};
            let widthStyles = {};
            let paddingStyles = {};
            let textMarginsStyles = {};
            let textBorderRadiusStyles = {};

            if (this.element.config.sliderItems.value) {
                for (let i = 0; i < this.element.config.sliderItems.value.length; i++) {
                    styles[i] = {
                        'background-color': this.element.config.sliderItems.value[i].backgroundColor || null,
                        '-webkit-backdrop-filter': `blur(${this.element.config.sliderItems.value[i].backgroundBlur || null})`,
                        'backdrop-filter': `blur(${this.element.config.sliderItems.value[i].backgroundBlur || null})`,
                    }

                    if (this.element.config.sliderItems.value[i].textMinWidth && this.element.config.sliderItems.value[i].textMaxWidth) {
                        widthStyles[i] = {
                            width: `clamp( ${this.element.config.sliderItems.value[i].textMinWidth}, 50%, ${this.element.config.sliderItems.value[i].textMaxWidth} )`
                        }
                        styles[i] = {...styles[i], ...widthStyles[i]};
                    } else {
                        widthStyles[i] = {
                            width: this.element.config.sliderItems.value[i].textMinWidth || null,
                            'max-width': this.element.config.sliderItems.value[i].textMaxWidth || null
                        }
                        styles[i] = {...styles[i], ...widthStyles[i]};
                    }

                    if (this.element.config.sliderItems.value[i].textPaddings) {
                        paddingStyles[i] = {
                            padding: `${this.element.config.sliderItems.value[i].textPaddingTop} ${this.element.config.sliderItems.value[i].textPaddingRight} ${this.element.config.sliderItems.value[i].textPaddingBottom} ${this.element.config.sliderItems.value[i].textPaddingLeft}`
                        }
                        styles[i] = {...styles[i], ...paddingStyles[i]};
                    }

                    if (this.element.config.sliderItems.value[i].textMargins) {
                        textMarginsStyles[i] = {
                            margin: `${this.element.config.sliderItems.value[i].textMarginTop} ${this.element.config.sliderItems.value[i].textMarginRight} ${this.element.config.sliderItems.value[i].textMarginBottom} ${this.element.config.sliderItems.value[i].textMarginLeft}`
                        }
                        styles[i] = {...styles[i], ...textMarginsStyles[i]};
                    }

                    if (this.element.config.sliderItems.value[i].textBorderRadius) {
                        textBorderRadiusStyles[i] = {
                            'border-radius': `${this.element.config.sliderItems.value[i].textBorderRadiusTopLeft} ${this.element.config.sliderItems.value[i].textBorderRadiusTopRight} ${this.element.config.sliderItems.value[i].textBorderRadiusBottomRight} ${this.element.config.sliderItems.value[i].textBorderRadiusBottomLeft}`
                        }
                        styles[i] = {...styles[i], ...textBorderRadiusStyles[i]};
                    }
                }
            }

            return styles;
        },

        placeholderStyles() {
            let styles = {};

            if (this.element.config.sliderItems.value) {
                for (let i = 0; i < this.element.config.sliderItems.value.length; i++) {
                    styles[i] = {
                        'backgroundColor': this.element.config.sliderItems.value[i].color || null,
                        '-webkit-backdrop-filter': `blur(${this.element.config.sliderItems.value[i].backgroundBlur || null})`,
                        'backdrop-filter': `blur(${this.element.config.sliderItems.value[i].backgroundBlur || null})`,
                    }
                }
            }

            return styles;
        },

        editorStyles() {
            let styles = {};

            if (this.element.config.sliderItems.value) {
                for (let i = 0; i < this.element.config.sliderItems.value.length; i++) {
                    styles[i] = {
                        'color': this.element.config.sliderItems.value[i].color || null,
                    }
                }
            }

            return styles;
        },

        textValue() {
            const text = {};
            const items = this.element?.config?.sliderItems?.value ?? [];
            for (let i = 0; i < items.length; i++) {
                text[i] = items[i]?.text && typeof items[i].text === 'object'
                    ? (items[i].text.value ?? null)
                    : (items[i]?.text ?? null);
            }

            return text;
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

        slidesToShow()  {
            let itemsCount = 1;

            if (this.element?.config?.multipleItems?.value) {
                if (this.cmsPageState.currentCmsDeviceView === 'mobile') {
                    itemsCount = this.element?.config?.itemsSM?.value;
                } else if (this.cmsPageState.currentCmsDeviceView === 'tablet-landscape') {
                    itemsCount = this.element?.config?.itemsMD?.value;
                } else {
                    itemsCount = this.element?.config?.items?.value;
                }

                itemsCount = Math.ceil(itemsCount ?? 1); // round because of edge padding

                if (!Number.isFinite(itemsCount)) {
                    itemsCount = 1;
                }
            }

            return itemsCount;
        },

        customTextEditorButtons() {
            return [
                createTextEditorDataMappingButton(() => this.availableDataMappings),
            ];
        }
    },

    watch: {
        sliderItems: {
            handler(sliderItems) {
                // an item can lose its media when the media was deleted
                const first = sliderItems?.find((item) => item.media);

                if (first) {
                    this.mediaUrl = first.media.url;
                    this.mediaType = first.media.mediaType?.name;

                    this.$emit('active-image-change', first.media);
                } else {
                    this.mediaUrl = this.assetFilter(this.imgPath);
                    this.mediaType = this.fallbackType;
                }
            },
            deep: true,
        },

        'element.currentItem': {
            handler() {
                this.setSliderItem(this.sliderItems[this.element.currentItem]?.media, this.element.currentItem);
            }
        },
    },

    created() {
        this.createdComponent();
    },

    methods: {
        createdComponent() {
            this.initElementConfig('zen-image-slider');
            this.initElementData('zen-image-slider');

            const first = this.sliderItems?.find((item) => item.media);

            if (first) {
                this.mediaUrl = first.media.url;
                this.mediaType = first.media.mediaType?.name;

                this.$emit('active-image-change', first.media);
            } else {
                this.mediaUrl = this.assetFilter(this.imgPath);
                this.mediaType = this.fallbackType;
            }
        },

        setSliderItem(mediaItem, index) {
            if (!mediaItem) {
                return;
            }

            const total = this.sliderItems?.length || 0;

            const maxPos = Math.max(0, total - this.slidesToShow);

            this.sliderPos = Math.min(index, maxPos);

            this.mediaUrl = mediaItem.url;
            this.mediaType = mediaItem.mediaType?.name;

            this.$emit('active-image-change', mediaItem, this.sliderPos);
        },

        activeButtonClass(url) {
            return {
                'is--active': this.mediaUrl === url,
            };
        },

        setSliderArrowItem(direction = 1) {
            if (this.sliderItems.length <= this.slidesToShow) {
                return;
            }

            const total = this.sliderItems.length;
            const maxPos = total - this.slidesToShow;

            this.sliderPos += direction;

            if (this.sliderPos > maxPos) {
                this.sliderPos = 0;
            }

            if (this.sliderPos < 0) {
                this.sliderPos = maxPos;
            }

            const media = this.sliderItems[this.sliderPos]?.media;

            if (!media) {
                return;
            }

            this.mediaUrl = media.url;
            this.mediaType = media.mediaType?.name;

            this.$emit('active-image-change', media, this.sliderPos);
        },

        onTextBlur(content, index) {
            this.emitChanges(content, index);
        },

        onTextInput(content, index) {
            this.emitChanges(content, index);
        },

        emitChanges(content, index) {
            for (let i = 0; i < this.element.config.sliderItems.value.length; i++) {
                if (content !== this.element.config.sliderItems.value[index].text.value) {
                    this.element.config.sliderItems.value[index].text.value = content;
                    this.$emit('element-update', this.element);
                }
            }
        },
    },
});
