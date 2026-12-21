import './component';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-marquee',
    label: 'sw-cms.blocks.zenMarquee.label',
    category: 'blockCategoryZenHorizonElements',
    component: 'sw-cms-block-zen-marquee',
    previewComponent: 'sw-cms-preview-zen-marquee',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: '0px',
        marginRight: '0px',
        sizingMode: 'boxed'
    },
    slots: {
        content: 'zen-marquee',
    }
});
