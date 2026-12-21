import './component';
import './config';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

const Criteria = Shopware.Data.Criteria;
const criteria = new Criteria();

Shopware.Service('cmsService').registerCmsElement({
    name: 'zen-category-listing',
    label: 'sw-cms.elements.zenCategoryListing.label',
    component: 'sw-cms-el-zen-category-listing',
    configComponent: 'sw-cms-el-config-zen-category-listing',
    previewComponent: 'sw-cms-el-preview-zen-category-listing',
    defaultConfig: {
        customEntryPoint: {
            source: 'static',
            value: false,
        },
        customCategoryList: {
            source: 'static',
            value: false,
        },
        category: {
            source: 'static',
            value: null,
            entity: {
                name: 'category',
                criteria: criteria
            }
        },
        categoryList: {
            source: 'static',
            value: null,
            entity: {
                name: 'category',
                criteria: criteria
            }
        },
        layout: {
            source: 'static',
            value: 'imageText'
        },
        itemsXS: {
            source: 'static',
            value: 1,
        },
        itemsSM: {
            source: 'static',
            value: 2,
        },
        itemsMD: {
            source: 'static',
            value: 3,
        },
        itemsLG: {
            source: 'static',
            value: 3,
        },
        itemsXL: {
            source: 'static',
            value: 4,
        },
        itemsXXL: {
            source: 'static',
            value: 4,
        },
        sliderXS: {
            source: 'static',
            value: true,
        },
        sliderSM: {
            source: 'static',
            value: true,
        },
        sliderMD: {
            source: 'static',
            value: false,
        },
        sliderLG: {
            source: 'static',
            value: false,
        },
        sliderXL: {
            source: 'static',
            value: false,
        },
        sliderXXL: {
            source: 'static',
            value: false,
        },
        navigationArrows: {
            source: 'static',
            value: 'outside',
        },
        gutter: {
            source: 'static',
            value: '16px',
        },
        showHiddenCategories: {
            source: 'static',
            value: false,
        },
        elementBackgroundColor: {
            source: 'static',
            value: 'transparent',
        },
        elementBorder: {
            source: 'static',
            value: false,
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
            value: false
        },
        elementBorderRadiusTopLeft: {
            source: 'static',
            value: "3px"
        },
        elementBorderRadiusTopRight: {
            source: 'static',
            value: "3px"
        },
        elementBorderRadiusBottomRight: {
            source: 'static',
            value: "3px"
        },
        elementBorderRadiusBottomLeft: {
            source: 'static',
            value: "3px"
        },
        elementPaddings: {
            source: 'static',
            value: false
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
            value: '400'
        },
        textColor: {
            source: 'static',
            value: '#333333',
        },
        textBackgroundColor: {
            source: 'static',
            value: '#ffffff',
        },
        textBackgroundBlur: {
            source: 'static',
            value: '0px',
        },
        textPosition: {
            source: 'static',
            value: 'over-image',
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
            value: '300px'
        },
        textPaddings: {
            source: 'static',
            value: true
        },
        textPaddingTop: {
            source: 'static',
            value: "8px"
        },
        textPaddingRight: {
            source: 'static',
            value: "16px"
        },
        textPaddingBottom: {
            source: 'static',
            value: "8px"
        },
        textPaddingLeft: {
            source: 'static',
            value: "16px"
        },
        textMargins: {
            source: 'static',
            value: true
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
            value: true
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
            value: "show-arrow"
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
            value: '50%',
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
            value: "6px"
        },
        imageBorderRadiusTopRight: {
            source: 'static',
            value: "6px"
        },
        imageBorderRadiusBottomRight: {
            source: 'static',
            value: "6px"
        },
        imageBorderRadiusBottomLeft: {
            source: 'static',
            value: "6px"
        },
        customClasses: {
            source: 'static',
            value: null,
        },
        shadow: {
            source: 'static',
            value: 'none',
        },
        imageHover: {
            source: 'static',
            value: 'zoom',
        },
    },
});
