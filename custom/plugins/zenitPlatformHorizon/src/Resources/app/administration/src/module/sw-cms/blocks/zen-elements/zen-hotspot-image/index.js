import './component';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-hotspot-image',
    label: 'sw-cms.blocks.zenHotspotImage.label',
    category: 'blockCategoryZenHorizonElements',
    component: 'sw-cms-block-zen-hotspot-image',
    previewComponent: 'sw-cms-preview-zen-hotspot-image',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed'
    },
    slots: {
        content: {
            type: 'zen-hotspot-image',
            default: {
                data: {
                    media: {
                        value: 'bundles/zenitplatformhorizon/administration/static/img/cms/preview-large-1.webp',
                        source: 'default',
                    }
                }
            }
        }
    }
});
