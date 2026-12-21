import './component';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-before-after',
    label: 'sw-cms.blocks.zenBeforeAfter.label',
    category: 'blockCategoryZenHorizonElements',
    component: 'sw-cms-block-zen-before-after',
    previewComponent: 'sw-cms-preview-zen-before-after',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed'
    },
    slots: {
        content: {
            type: 'zen-before-after',
            default: {
                data: {
                    mediaBefore: {
                        value: 'bundles/zenitplatformhorizon/administration/static/img/cms/preview-large-1.webp',
                        source: 'default',
                    },
                    mediaAfter: {
                        value: 'bundles/zenitplatformhorizon/administration/static/img/cms/preview-large-5.webp',
                        source: 'default',
                    }
                }
            }
        }
    }
});
