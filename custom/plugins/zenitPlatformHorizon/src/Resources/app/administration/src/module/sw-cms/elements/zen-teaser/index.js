import './component';
import './config';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsElement({
    name: 'zen-teaser',
    label: 'sw-cms.elements.zenTeaser.label',
    component: 'sw-cms-el-zen-teaser',
    configComponent: 'sw-cms-el-config-zen-teaser',
    previewComponent: 'sw-cms-el-preview-zen-teaser',
    defaultConfig: {
        text: {
            source: 'static',
            value: 'Lorem ipsum dolor',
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
        url: {
            source: 'static',
            value: null,
        },
        ariaLabel: {
            source: 'static',
            value: null,
        },
        newTab: {
            source: 'static',
            value: false,
        },
        minHeight: {
            source: 'static',
            value: '340px',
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
        color: {
            source: 'static',
            value: '#333333',
        },
        backgroundColor: {
            source: 'static',
            value: '#ffffff',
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
        textBorderRadius: {
            source: 'static',
            value: false
        },
        textBorderRadiusTopLeft: {
            source: 'static',
            value: "2px"
        },
        textBorderRadiusTopRight: {
            source: 'static',
            value: "2px"
        },
        textBorderRadiusBottomRight: {
            source: 'static',
            value: "2px"
        },
        textBorderRadiusBottomLeft: {
            source: 'static',
            value: "2px"
        },
        textHover: {
            source: 'static',
            value: "none"
        },
        textPaddings: {
            source: 'static',
            value: false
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
        verticalTextAlign: {
            source: 'static',
            value: 'flex-end',
        },
        horizontalTextAlign: {
            source: 'static',
            value: 'flex-start',
        },
        textMinWidth: {
            source: 'static',
            value: null
        },
        textMaxWidth: {
            source: 'static',
            value: '300px'
        },
        customClasses: {
            source: 'static',
            value: null,
        },
        shadow: {
            source: 'static',
            value: 'none',
        },
        animationIn: {
            source: 'static',
            value: 'none',
        },
        animationOut: {
            source: 'static',
            value: 'none',
        },
        imageHover: {
            source: 'static',
            value: 'none',
        },
    },
});