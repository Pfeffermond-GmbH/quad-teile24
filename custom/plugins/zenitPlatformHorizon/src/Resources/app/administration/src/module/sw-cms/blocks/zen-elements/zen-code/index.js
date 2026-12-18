import './component';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-code',
    label: 'sw-cms.blocks.zenCode.label',
    category: 'blockCategoryZenHorizonElements',
    component: 'sw-cms-block-zen-code',
    previewComponent: 'sw-cms-preview-zen-code',
    defaultConfig: {
        marginBottom: '0px',
        marginTop: '0px',
        marginLeft: '0px',
        marginRight: '0px',
        sizingMode: 'boxed'
    },
    slots: {
        content: 'zen-code',
    }
});
