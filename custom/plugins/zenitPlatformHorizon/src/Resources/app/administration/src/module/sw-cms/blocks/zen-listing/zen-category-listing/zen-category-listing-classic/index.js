import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-category-listing-classic',
    label: 'sw-cms.blocks.zen-category-listing-classic.label',
    category: 'blockCategoryZenHorizonListing',
    component: 'sw-cms-block-zen-category-listing-classic',
    previewComponent: 'sw-cms-preview-zen-category-listing-classic',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed'
    },
    slots: {
        content: {
            type: 'zen-category-listing',
            default: {
                config: {
                    layout: {
                        source: 'static',
                        value: 'imageText'
                    },
                    itemsXL: {
                        source: 'static',
                        value: 4,
                    },
                    itemsLG: {
                        source: 'static',
                        value: 3,
                    },
                    itemsMD: {
                        source: 'static',
                        value: 3,
                    },
                    itemsSM: {
                        source: 'static',
                        value: 2,
                    },
                    itemsXS: {
                        source: 'static',
                        value: 1,
                    },
                    gutter: {
                        source: 'static',
                        value: '16px',
                    },
                    elementBackgroundColor: {
                        source: 'static',
                        value: '#ffffff',
                    },
                    elementBorder: {
                        source: 'static',
                        value: true
                    },
                    elementBorderWidth: {
                        source: 'static',
                        value: '1px',
                    },
                    elementBorderStyle: {
                        source: 'static',
                        value: 'solid',
                    },
                    elementBorderColor: {
                        source: 'static',
                        value: 'var(--zen-border-color)',
                    },
                    elementBorderRadius: {
                        source: 'static',
                        value: true
                    },
                    elementBorderRadiusTopLeft: {
                        source: 'static',
                        value: "6px"
                    },
                    elementBorderRadiusTopRight: {
                        source: 'static',
                        value: "6px"
                    },
                    elementBorderRadiusBottomRight: {
                        source: 'static',
                        value: "6px"
                    },
                    elementBorderRadiusBottomLeft: {
                        source: 'static',
                        value: "6px"
                    },
                    elementPaddings: {
                        source: 'static',
                        value: true
                    },
                    elementPaddingTop: {
                        source: 'static',
                        value: "8px"
                    },
                    elementPaddingRight: {
                        source: 'static',
                        value: "8px"
                    },
                    elementPaddingBottom: {
                        source: 'static',
                        value: "8px"
                    },
                    elementPaddingLeft: {
                        source: 'static',
                        value: "8px"
                    },
                    animationIn: {
                        source: 'static',
                        value: 'none',
                    },
                    animationOut: {
                        source: 'static',
                        value: 'none',
                    },
                    fontFamily: {
                        source: 'static',
                        value: 'base'
                    },
                    textAlign: {
                        source: 'static',
                        value: 'center'
                    },
                    fontSize: {
                        source: 'static',
                        value: '16px'
                    },
                    fontWeight: {
                        source: 'static',
                        value: '500'
                    },
                    textColor: {
                        source: 'static',
                        value: 'var(--zen-text-color)',
                    },
                    textBackgroundColor: {
                        source: 'static',
                        value: 'transparent',
                    },
                    textBackgroundBlur: {
                        source: 'static',
                        value: '0px',
                    },
                    textPosition: {
                        source: 'static',
                        value: 'next-to-image',
                    },
                    textHorizontalAlign: {
                        source: 'static',
                        value: 'center',
                    },
                    textVerticalAlign: {
                        source: 'static',
                        value: 'flex-end',
                    },
                    textMinWidth: {
                        source: 'static',
                        value: null
                    },
                    textMaxWidth: {
                        source: 'static',
                        value: null
                    },
                    textPaddings: {
                        source: 'static',
                        value: true
                    },
                    textPaddingTop: {
                        source: 'static',
                        value: "16px"
                    },
                    textPaddingRight: {
                        source: 'static',
                        value: "16px"
                    },
                    textPaddingBottom: {
                        source: 'static',
                        value: "16px"
                    },
                    textPaddingLeft: {
                        source: 'static',
                        value: "16px"
                    },
                    textMargins: {
                        source: 'static',
                        value: false
                    },
                    textMarginTop: {
                        source: 'static',
                        value: "20px"
                    },
                    textMarginRight: {
                        source: 'static',
                        value: "20px"
                    },
                    textMarginBottom: {
                        source: 'static',
                        value: "20px"
                    },
                    textMarginLeft: {
                        source: 'static',
                        value: "20px"
                    },
                    textBorderRadius: {
                        source: 'static',
                        value: false
                    },
                    textBorderRadiusTopLeft: {
                        source: 'static',
                        value: "3px"
                    },
                    textBorderRadiusTopRight: {
                        source: 'static',
                        value: "3px"
                    },
                    textBorderRadiusBottomRight: {
                        source: 'static',
                        value: "3px"
                    },
                    textBorderRadiusBottomLeft: {
                        source: 'static',
                        value: "3px"
                    },
                    textHover: {
                        source: 'static',
                        value: "distance-arrow"
                    },
                    displayMode: {
                        source: 'static',
                        value: 'cover',
                    },
                    minHeight: {
                        source: 'static',
                        value: '200px',
                    },
                    imageHorizontalAlign: {
                        source: 'static',
                        value: 'center',
                    },
                    imageVerticalAlign: {
                        source: 'static',
                        value: 'center',
                    },
                    overlay: {
                        source: 'static',
                        value: false,
                    },
                    overlayColor: {
                        source: 'static',
                        value: "#000000",
                    },
                    overlayOpacity: {
                        source: 'static',
                        value: '25%',
                    },
                    gradientOverlay: {
                        source: 'static',
                        value: false,
                    },
                    gradientAngle: {
                        source: 'static',
                        value: 'to top',
                    },
                    imageBorderRadius: {
                        source: 'static',
                        value: true
                    },
                    imageBorderRadiusTopLeft: {
                        source: 'static',
                        value: "3px"
                    },
                    imageBorderRadiusTopRight: {
                        source: 'static',
                        value: "3px"
                    },
                    imageBorderRadiusBottomRight: {
                        source: 'static',
                        value: "3px"
                    },
                    imageBorderRadiusBottomLeft: {
                        source: 'static',
                        value: "3px"
                    },
                    customClasses: {
                        source: 'static',
                        value: null,
                    },
                    imageHover: {
                        source: 'static',
                        value: 'zoom',
                    },
                }
            }
        }
    }
});
