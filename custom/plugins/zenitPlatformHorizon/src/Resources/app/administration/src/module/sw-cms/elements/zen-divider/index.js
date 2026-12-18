import './component';
import './config';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsElement({
    name: 'zen-divider',
    label: 'sw-cms.elements.zenDivider.label',
    component: 'sw-cms-el-zen-divider',
    configComponent: 'sw-cms-el-config-zen-divider',
    previewComponent: 'sw-cms-el-preview-zen-divider',
    defaultConfig: {
        dividerStyle: {
            source: 'static',
            value: 'solid',
        },
        text: {
            source: 'static',
            value: '',
        },
        hTag: {
            source: 'static',
            value: 'div',
        },
        customClasses: {
            source: 'static',
            value: null,
        },
        dividerColor: {
            source: 'static',
            value: '#b3bfcc',
        },
        dividerHeight: {
            source: 'static',
            value: '2px',
        },
        dividerWidth: {
            source: 'static',
            value: '100%'
        },
        verticalAlign: {
            source: 'static',
            value: 'center',
        },
        horizontalAlign: {
            source: 'static',
            value: 'center',
        },
        color: {
            source: 'static',
            value: '#333333',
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
        }
    }
});
