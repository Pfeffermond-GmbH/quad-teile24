import './component';
import './config';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsElement({
    name: 'zen-features',
    label: 'sw-cms.elements.zenFeatures.label',
    component: 'sw-cms-el-zen-features',
    configComponent: 'sw-cms-el-config-zen-features',
    previewComponent: 'sw-cms-el-preview-zen-features',
    defaultConfig: {
        feature1Icon: {
            source: 'static',
            value: 'checkmark'
        },
        feature1: {
            source: 'static',
            value: ''
        },
        feature2Icon: {
            source: 'static',
            value: 'checkmark'
        },
        feature2: {
            source: 'static',
            value: ''
        },
        feature3Icon: {
            source: 'static',
            value: 'checkmark'
        },
        feature3: {
            source: 'static',
            value: ''
        },
        feature4Icon: {
            source: 'static',
            value: 'checkmark'
        },
        feature4: {
            source: 'static',
            value: ''
        },
        appearance: {
            source: 'static',
            value: 'iconsLeft'
        },
        fontFamily: {
            source: 'static',
            value: 'headline'
        },
        alignment: {
            source: 'static',
            value: 'start'
        },
        textAlignment: {
            source: 'static',
            value: 'start'
        },
        fontSize: {
            source: 'static',
            value: '20px'
        },
        iconSize: {
            source: 'static',
            value: '22px'
        },
        fontWeight: {
            source: 'static',
            value: '600'
        },
        textColor: {
            source: 'static',
            value: '#333333',
        },
        iconColor: {
            source: 'static',
            value: '#333333',
        },
        customClasses: {
            source: 'static',
            value: null,
        },
    }
});
