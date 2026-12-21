import './component';
import './preview';

import { CUSTOM_FIELD, DEFAULT_STRUCTURE } from './zen-grid-dynamic.helper';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-grid-dynamic',
    label: 'sw-cms.blocks.zenGrids.zen-grid-dynamic.label',
    category: 'blockCategoryZenHorizonGrids',
    zenAdditionalCategories: ['blockCategoryZenHorizonLayouts'],
    component: 'sw-cms-block-zen-grid-dynamic',
    previewComponent: 'sw-cms-preview-zen-grid-dynamic',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed',
        customFields: {
            [CUSTOM_FIELD]: DEFAULT_STRUCTURE,
        },
    },
    slots: {
        '5c50cc09': 'zen-grid-placeholder',
        'a91e74cd': 'zen-grid-placeholder',
    },
});
