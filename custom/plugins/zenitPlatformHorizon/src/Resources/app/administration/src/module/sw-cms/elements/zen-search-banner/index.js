import './component';
import './config';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsElement({
    name: 'zen-search-banner',
    label: 'sw-cms.elements.zenSearchBanner.label',
    component: 'sw-cms-el-zen-search-banner',
    configComponent: 'sw-cms-el-config-zen-search-banner',
    previewComponent: 'sw-cms-el-preview-zen-search-banner',
    defaultConfig: {
        textBeforeCodeEditor: {
            source: 'static',
            value: false,
        },
        textBefore: {
            source: 'static',
            value: '<h2>Lorem ipsum dolor sit amet. \n' +
                'At vero eos.</h2>',
        },
        headlineBeforeScale: {
            source: 'static',
            value: false,
        },
        textBeforeScale: {
            source: 'static',
            value: false,
        },
        textAfterCodeEditor: {
            source: 'static',
            value: false,
        },
        textAfter: {
            source: 'static',
            value: '',
        },
        headlineAfterScale: {
            source: 'static',
            value: false,
        },
        textAfterScale: {
            source: 'static',
            value: false,
        },
        media: {
            source: 'static',
            value: null,
            required: true,
            entity: {
                name: 'media',
            },
        },
        lazyLoading: {
            source: 'static',
            value: 'inherit',
        },
        isDecorative: {
            source: 'static',
            value: false,
        },
        useFetchPriority: {
            source: 'static',
            value: false,
        },
        displayMode: {
            source: 'static',
            value: 'standard',
        },
        minHeight: {
            source: 'static',
            value: '50vh',
        },
        horizontalImageAlign: {
            source: 'static',
            value: 'center',
        },
        verticalImageAlign: {
            source: 'static',
            value: 'center',
        },
        horizontalAlign: {
            source: 'static',
            value: null,
        },
        verticalAlign: {
            source: 'static',
            value: null,
        },
        textColor: {
            source: 'static',
            value: '#ffffff',
        },
        backgroundColor: {
            source: 'static',
            value: 'transparent',
        },
        backgroundBlur: {
            source: 'static',
            value: '0px',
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
            value: "50%",
        },
        hideHeaderSearch: {
            source: 'static',
            value: false
        },
        searchLarge: {
            source: 'static',
            value: false
        },
        customSearchField: {
            source: 'static',
            value: false
        },
        searchBackgroundColor: {
            source: 'static',
            value: '#ffffff',
        },
        searchFocusBackgroundColor: {
            source: 'static',
            value: '#ededed',
        },
        searchColor: {
            source: 'static',
            value: '#333333',
        },
        searchFocusColor: {
            source: 'static',
            value: '#333333',
        },
        searchBorderColor: {
            source: 'static',
            value: '#ffffff',
        },
        searchFocusBorderColor: {
            source: 'static',
            value: '#ededed',
        },
        contentBorderRadius: {
            source: 'static',
            value: false
        },
        contentBorderRadiusTopLeft: {
            source: 'static',
            value: "2px"
        },
        contentBorderRadiusTopRight: {
            source: 'static',
            value: "2px"
        },
        contentBorderRadiusBottomRight: {
            source: 'static',
            value: "2px"
        },
        contentBorderRadiusBottomLeft: {
            source: 'static',
            value: "2px"
        },
        contentPaddings: {
            source: 'static',
            value: false
        },
        contentPaddingTop: {
            source: 'static',
            value: "8px"
        },
        contentPaddingRight: {
            source: 'static',
            value: "16px"
        },
        contentPaddingBottom: {
            source: 'static',
            value: "8px"
        },
        contentPaddingLeft: {
            source: 'static',
            value: "16px"
        },
        contentMargins: {
            source: 'static',
            value: false
        },
        contentMarginTop: {
            source: 'static',
            value: "20px"
        },
        contentMarginRight: {
            source: 'static',
            value: "20px"
        },
        contentMarginBottom: {
            source: 'static',
            value: "20px"
        },
        contentMarginLeft: {
            source: 'static',
            value: "20px"
        },
        imageBorderRadius: {
            source: 'static',
            value: false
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
        verticalContentAlign: {
            source: 'static',
            value: 'center',
        },
        horizontalContentAlign: {
            source: 'static',
            value: 'center',
        },
        contentMinWidth: {
            source: 'static',
            value: null
        },
        contentMaxWidth: {
            source: 'static',
            value: '480px'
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
            value: 'none',
        },
    },
});
