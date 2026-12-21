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
        // existing elements have no count and keep the four fields they were
        // created with, so the storefront falls back to 4 wherever the key is missing
        count: {
            source: 'static',
            value: 4
        },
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
        feature5Icon: {
            source: 'static',
            value: 'checkmark'
        },
        feature5: {
            source: 'static',
            value: ''
        },
        feature6Icon: {
            source: 'static',
            value: 'checkmark'
        },
        feature6: {
            source: 'static',
            value: ''
        },
        feature7Icon: {
            source: 'static',
            value: 'checkmark'
        },
        feature7: {
            source: 'static',
            value: ''
        },
        feature8Icon: {
            source: 'static',
            value: 'checkmark'
        },
        feature8: {
            source: 'static',
            value: ''
        },
        feature9Icon: {
            source: 'static',
            value: 'checkmark'
        },
        feature9: {
            source: 'static',
            value: ''
        },
        feature10Icon: {
            source: 'static',
            value: 'checkmark'
        },
        feature10: {
            source: 'static',
            value: ''
        },
        feature11Icon: {
            source: 'static',
            value: 'checkmark'
        },
        feature11: {
            source: 'static',
            value: ''
        },
        feature12Icon: {
            source: 'static',
            value: 'checkmark'
        },
        feature12: {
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
