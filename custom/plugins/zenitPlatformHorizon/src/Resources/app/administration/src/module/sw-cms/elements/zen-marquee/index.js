import './component';
import './config';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsElement({
    name: 'zen-marquee',
    label: 'sw-cms.elements.zenMarquee.label',
    component: 'sw-cms-el-zen-marquee',
    configComponent: 'sw-cms-el-config-zen-marquee',
    previewComponent: 'sw-cms-el-preview-zen-marquee',
    defaultConfig: {
        marqueeItems: {
            source: 'static',
            value: [
                {
                    text: 'Lorem ipsum dolor sit amet',
                    icon: 'none',
                    url: null,
                    newTab: false,
                },
            ],
        },
        separator: {
            source: 'static',
            value: '—',
        },
        angle: {
            source: 'static',
            value: 0,
        },
        direction: {
            source: 'static',
            value: 'left',
        },
        speed: {
            source: 'static',
            value: 30,
        },
        pauseOnHover: {
            source: 'static',
            value: true,
        },
        itemSpacing: {
            source: 'static',
            value: '80px',
        },
        bandPadding: {
            source: 'static',
            value: '12px',
        },
        verticalAlign: {
            source: 'static',
            value: 'center',
        },
        backgroundColor: {
            source: 'static',
            value: '#faff66',
        },
        textColor: {
            source: 'static',
            value: '#000000',
        },
        iconColor: {
            source: 'static',
            value: '#000000',
        },
        fontFamily: {
            source: 'static',
            value: 'headline',
        },
        fontSize: {
            source: 'static',
            value: '24px',
        },
        fontWeight: {
            source: 'static',
            value: '400',
        },
        textTransform: {
            source: 'static',
            value: 'none',
        },
        letterSpacing: {
            source: 'static',
            value: '0px',
        },
        textStyle: {
            source: 'static',
            value: 'fill',
        },
        outlineWidth: {
            source: 'static',
            value: '1px',
        },
        border: {
            source: 'static',
            value: false,
        },
        borderColor: {
            source: 'static',
            value: '#000000',
        },
        borderWidth: {
            source: 'static',
            value: '1px',
        },
        fadeEdges: {
            source: 'static',
            value: false,
        },
        fadeWidth: {
            source: 'static',
            value: '80px',
        },
        backBand: {
            source: 'static',
            value: false,
        },
        backAngle: {
            source: 'static',
            value: 0,
        },
        backDirection: {
            source: 'static',
            value: 'right',
        },
        backSpeed: {
            source: 'static',
            value: 30,
        },
        backBackgroundColor: {
            source: 'static',
            value: '#f2f2f2',
        },
        backTextColor: {
            source: 'static',
            value: '#cccccc',
        },
        backOpacity: {
            source: 'static',
            value: '100%',
        },
        backOffset: {
            source: 'static',
            value: '-1%',
        },
        customClasses: {
            source: 'static',
            value: null,
        },
    },
});
