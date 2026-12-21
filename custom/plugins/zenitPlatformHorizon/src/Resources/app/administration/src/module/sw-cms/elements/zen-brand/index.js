import './component';
import './config';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsElement({
    name: 'zen-brand',
    label: 'sw-cms.elements.zenBrand.label',
    component: 'sw-cms-el-zen-brand',
    configComponent: 'sw-cms-el-config-zen-brand',
    previewComponent: 'sw-cms-el-preview-zen-brand',
    defaultConfig: {
        title: {
            source: 'static',
            value: '',
        },
        titleTag: {
            source: 'static',
            value: 'h2',
        },
        selectionMode: {
            source: 'static',
            value: 'manual',
        },
        manufacturers: {
            source: 'static',
            value: [],
            required: true,
        },
        limit: {
            source: 'static',
            value: 24,
        },
        onlyWithLogo: {
            source: 'static',
            value: false,
        },
        itemsXS: {
            source: 'static',
            value: 2,
        },
        itemsSM: {
            source: 'static',
            value: 3,
        },
        itemsMD: {
            source: 'static',
            value: 4,
        },
        itemsLG: {
            source: 'static',
            value: 5,
        },
        itemsXL: {
            source: 'static',
            value: 6,
        },
        itemsXXL: {
            source: 'static',
            value: 6,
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
            value: true,
        },
        sliderLG: {
            source: 'static',
            value: true,
        },
        sliderXL: {
            source: 'static',
            value: true,
        },
        sliderXXL: {
            source: 'static',
            value: true,
        },
        navigationArrows: {
            source: 'static',
            value: 'outside',
        },
        navigationDots: {
            source: 'static',
            value: false,
        },
        gutter: {
            source: 'static',
            value: '16px',
        },
        rotate: {
            source: 'static',
            value: false,
        },
        autoplayTimeout: {
            source: 'static',
            value: 3000,
        },
        speed: {
            source: 'static',
            value: 300,
        },
        logoHeight: {
            source: 'static',
            value: '60px',
        },
        showName: {
            source: 'static',
            value: false,
        },
        linkType: {
            source: 'static',
            value: 'none',
        },
        newTab: {
            source: 'static',
            value: true,
        },
        customTile: {
            source: 'static',
            value: false,
        },
        tileBackgroundColor: {
            source: 'static',
            value: '#ffffff',
        },
        tileBorderColor: {
            source: 'static',
            value: '#e1e4e8',
        },
        tileBorderWidth: {
            source: 'static',
            value: '1px',
        },
        tileBorderRadius: {
            source: 'static',
            value: '6px',
        },
        tilePadding: {
            source: 'static',
            value: '16px',
        },
        verticalAlign: {
            source: 'static',
            value: null,
        },
        customClasses: {
            source: 'static',
            value: null,
        },
    },
});
