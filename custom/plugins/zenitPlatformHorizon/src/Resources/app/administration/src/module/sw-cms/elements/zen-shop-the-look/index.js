import './component';
import './config';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsElement({
    name: 'zen-shop-the-look',
    label: 'sw-cms.elements.zenShopTheLook.label',
    component: 'sw-cms-el-zen-shop-the-look',
    configComponent: 'sw-cms-el-config-zen-shop-the-look',
    previewComponent: 'sw-cms-el-preview-zen-shop-the-look',
    defaultConfig: {
        // image
        media: {
            source: 'static',
            value: null,
            required: true,
            entity: {
                name: 'media',
            },
        },
        hotspots: {
            source: 'static',
            value: [],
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

        // texts
        headline: {
            source: 'static',
            value: '',
        },
        headlineTag: {
            source: 'static',
            value: 'h2',
        },
        description: {
            source: 'static',
            value: '',
        },
        textAlign: {
            source: 'static',
            value: 'left',
        },

        // slider, same options as the product slider element
        sliderDisplayMode: {
            source: 'static',
            value: 'standard',
        },
        sliderBoxLayout: {
            source: 'static',
            value: 'standard',
        },
        sliderElMinWidth: {
            source: 'static',
            value: '250px',
        },
        sliderBorder: {
            source: 'static',
            value: false,
        },
        sliderNavigationArrows: {
            source: 'static',
            value: 'outside',
        },
        sliderSpeed: {
            source: 'static',
            value: 300,
        },

        // hotspots
        hotspotIcon: {
            source: 'static',
            value: 'plus',
        },
        hotspotSize: {
            source: 'static',
            value: '32px',
        },
        hotspotColor: {
            source: 'static',
            value: '#ffffff',
        },
        hotspotIconColor: {
            source: 'static',
            value: '#212529',
        },
        hotspotPulse: {
            source: 'static',
            value: true,
        },

        // layout
        imagePosition: {
            source: 'static',
            value: 'left',
        },
        columnRatio: {
            source: 'static',
            value: '50-50',
        },
        // the image fills the width of its column by default
        displayMode: {
            source: 'static',
            value: 'stretch',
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
        // ... not configurable, the image always fills its column. The shared components of
        // zen-hotspot-image read these values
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
