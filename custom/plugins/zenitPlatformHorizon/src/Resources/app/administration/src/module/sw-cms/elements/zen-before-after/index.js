import './component';
import './config';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsElement({
    name: 'zen-before-after',
    label: 'sw-cms.elements.zenBeforeAfter.label',
    component: 'sw-cms-el-zen-before-after',
    configComponent: 'sw-cms-el-config-zen-before-after',
    previewComponent: 'sw-cms-el-preview-zen-before-after',
    defaultConfig: {
        mediaBefore: {
            source: 'static',
            value: null,
            required: true,
            entity: {
                name: 'media',
            },
        },
        mediaAfter: {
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
        showLabels: {
            source: 'static',
            value: true,
        },
        labelBefore: {
            source: 'static',
            value: null,
        },
        labelAfter: {
            source: 'static',
            value: null,
        },
        labelVisibility: {
            source: 'static',
            value: 'always',
        },
        labelPosition: {
            source: 'static',
            value: 'bottom',
        },
        labelColor: {
            source: 'static',
            value: '#ffffff',
        },
        labelBackgroundColor: {
            source: 'static',
            value: 'rgba(0, 0, 0, 0.4)',
        },
        labelBackgroundBlur: {
            source: 'static',
            value: '6px',
        },
        startingPoint: {
            source: 'static',
            value: 50,
        },
        hoverStart: {
            source: 'static',
            value: false,
        },
        smoothing: {
            source: 'static',
            value: false,
        },
        smoothingAmount: {
            source: 'static',
            value: 100,
        },
        controlColor: {
            source: 'static',
            value: '#ffffff',
        },
        controlShadow: {
            source: 'static',
            value: true,
        },
        addCircle: {
            source: 'static',
            value: true,
        },
        addCircleBlur: {
            source: 'static',
            value: true,
        },
        displayMode: {
            source: 'static',
            value: 'standard',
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
        customClasses: {
            source: 'static',
            value: null,
        },
        shadow: {
            source: 'static',
            value: 'none',
        },
    },
});
