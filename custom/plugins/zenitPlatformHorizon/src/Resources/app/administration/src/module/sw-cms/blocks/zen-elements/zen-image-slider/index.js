import './component';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-image-slider',
    label: 'sw-cms.blocks.zenImageSlider.label',
    category: 'blockCategoryZenHorizonElements',
    component: 'sw-cms-block-zen-image-slider',
    previewComponent: 'sw-cms-preview-zen-image-slider',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed',
    },
    slots: {
        imageSlider: {
            type: 'zen-image-slider',
            default: {
                config: {},
                data: {
                    sliderItems: {
                        source: 'default',
                        value: [
                            {
                                url: null,
                                newTab: false,
                                mediaId: null,
                                fileName: 'zenitplatformhorizon/static/img/cms/preview_two_large.webp',
                                mediaUrl: null,
                                text: null,
                                color: '#ffffff',
                                backgroundColor: 'transparent',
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
                                verticalImageAlign: 'center',
                                horizontalImageAlign: 'center',
                                overlay: false,
                                overlayColor: '#000000',
                                overlayOpacity: '50%',
                                animationIn: 'none',
                                animation: 'none',
                                customItemClasses: null,
                            },
                        ],
                    },
                },
            },
        },
    },
});
