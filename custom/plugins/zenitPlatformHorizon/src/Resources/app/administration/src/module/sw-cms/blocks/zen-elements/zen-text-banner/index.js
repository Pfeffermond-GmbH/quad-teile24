import './component';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-text-banner',
    label: 'sw-cms.blocks.zenTextBanner.label',
    category: 'blockCategoryZenHorizonElements',
    component: 'sw-cms-block-zen-text-banner',
    previewComponent: 'sw-cms-preview-zen-text-banner',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed'
    },
    slots: {
        content: {
            type: 'zen-text-banner',
            default: {
                data: {
                    media: {
                        value: 'bundles/zenitplatformhorizon/administration/static/img/cms/preview_four_large.webp',
                        source: 'default',
                    }
                }
            }
        }
    }
});