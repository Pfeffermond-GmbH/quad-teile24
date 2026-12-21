import './zen-tabs.store';
import './component';
import './config';

import { DEFAULT_TAB_TEXTS } from './zen-tabs.helper';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

/**
 * The tab bar of the zen-tabs block. It is only used in this block, so it is hidden in the element
 * selection and can not be replaced.
 */
Shopware.Service('cmsService').registerCmsElement({
    name: 'zen-tabs',
    label: 'sw-cms.elements.zenTabs.label',
    component: 'sw-cms-el-zen-tabs',
    configComponent: 'sw-cms-el-config-zen-tabs',
    hidden: true,
    removable: false,
    defaultConfig: {
        // { [tab id]: { title } }, structure and settings are stored in the block (zen_tabs)
        tabTexts: {
            source: 'static',
            value: DEFAULT_TAB_TEXTS,
        },
    },
});
