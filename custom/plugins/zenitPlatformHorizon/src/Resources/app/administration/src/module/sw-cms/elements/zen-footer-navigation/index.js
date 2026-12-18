import './component';
import './config';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsElement({
    name: 'zen-footer-navigation',
    label: 'sw-cms.elements.zenFooterNavigation.label',
    component: 'sw-cms-el-zen-footer-navigation',
    configComponent: 'sw-cms-el-config-zen-footer-navigation',
    previewComponent: 'sw-cms-el-preview-zen-footer-navigation',
    disabledConfigInfoTextKey: 'sw-cms.elements.zenFooterNavigation.configInfo',
});
