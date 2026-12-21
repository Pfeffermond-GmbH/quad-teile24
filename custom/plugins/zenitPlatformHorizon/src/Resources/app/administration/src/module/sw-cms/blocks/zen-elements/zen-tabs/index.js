import './component';
import './preview';

import { CUSTOM_FIELD, DEFAULT_STRUCTURE } from '../../../elements/zen-tabs/zen-tabs.helper';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-tabs',
    label: 'sw-cms.blocks.zenTabs.label',
    category: 'blockCategoryZenHorizonElements',
    component: 'sw-cms-block-zen-tabs',
    previewComponent: 'sw-cms-preview-zen-tabs',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed',
        customFields: {
            [CUSTOM_FIELD]: DEFAULT_STRUCTURE,
        },
    },
    slots: {
        tabs: 'zen-tabs',
        '759afdd4': 'zen-grid-placeholder',
        '825a238c': 'zen-grid-placeholder',
    },
});
