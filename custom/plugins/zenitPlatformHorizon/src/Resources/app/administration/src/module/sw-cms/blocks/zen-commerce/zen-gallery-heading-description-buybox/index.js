import './component';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-gallery-heading-description-buybox',
    label: 'sw-cms.blocks.zenGalleryHeadingDescriptionBuyBox.label',
    category: 'blockCategoryZenHorizonCommerce',
    component: 'sw-cms-block-zen-gallery-heading-description-buybox',
    previewComponent: 'sw-cms-preview-zen-gallery-heading-description-buybox',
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
        'right-center-before': 'zen-grid-placeholder',
        'right-center': 'buy-box',
        'right-center-after': 'zen-grid-placeholder',
        'right-bottom': 'product-description-reviews',
    },
});
