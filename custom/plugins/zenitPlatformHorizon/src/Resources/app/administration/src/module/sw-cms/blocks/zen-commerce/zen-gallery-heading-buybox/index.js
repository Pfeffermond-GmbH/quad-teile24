import './component';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-gallery-heading-buybox',
    label: 'sw-cms.blocks.zenGalleryHeadingBuyBox.label',
    category: 'blockCategoryZenHorizonCommerce',
    component: 'sw-cms-block-zen-gallery-heading-buybox',
    previewComponent: 'sw-cms-preview-zen-gallery-heading-buybox',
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
        'right-top-left': 'product-name',
        'right-top-right': 'manufacturer-logo',
        'right-bottom-before': 'zen-grid-placeholder',
        'right-bottom': 'buy-box',
        'right-bottom-after': 'zen-grid-placeholder',
    },
});
