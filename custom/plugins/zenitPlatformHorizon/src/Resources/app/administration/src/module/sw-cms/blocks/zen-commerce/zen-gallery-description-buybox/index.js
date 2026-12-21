import './component';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-gallery-description-buybox',
    label: 'sw-cms.blocks.zenGalleryDescriptionBuyBox.label',
    category: 'blockCategoryZenHorizonCommerce',
    component: 'sw-cms-block-zen-gallery-description-buybox',
    previewComponent: 'sw-cms-preview-zen-gallery-description-buybox',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed',
    },
    slots: {
        left: 'image-gallery',
        'left-after': 'zen-grid-placeholder',
        'right-top-before': 'zen-grid-placeholder',
        'right-top': 'buy-box',
        'right-top-after': 'zen-grid-placeholder',
        'right-bottom': 'product-description-reviews',
    },
});
