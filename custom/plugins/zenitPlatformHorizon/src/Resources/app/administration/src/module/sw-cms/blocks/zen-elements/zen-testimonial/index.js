import './component';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-testimonial',
    label: 'sw-cms.blocks.zenTestimonial.label',
    category: 'blockCategoryZenHorizonElements',
    component: 'sw-cms-block-zen-testimonial',
    previewComponent: 'sw-cms-preview-zen-testimonial',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed'
    },
    slots: {
        content: 'zen-testimonial',
    }
});
