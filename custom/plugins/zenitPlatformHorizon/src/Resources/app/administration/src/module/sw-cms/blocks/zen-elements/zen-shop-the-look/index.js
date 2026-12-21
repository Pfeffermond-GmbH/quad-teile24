import './component';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-shop-the-look',
    label: 'sw-cms.blocks.zenShopTheLook.label',
    category: 'blockCategoryZenHorizonElements',
    component: 'sw-cms-block-zen-shop-the-look',
    previewComponent: 'sw-cms-preview-zen-shop-the-look',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed'
    },
    slots: {
        content: {
            type: 'zen-shop-the-look',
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
