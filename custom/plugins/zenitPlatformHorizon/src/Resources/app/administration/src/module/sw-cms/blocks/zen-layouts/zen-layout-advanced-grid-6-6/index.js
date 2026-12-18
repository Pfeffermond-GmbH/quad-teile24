import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-layout-advanced-grid-6-6',
    label: 'sw-cms.blocks.zenLayouts.advanced-grid-6-6.label',
    category: 'blockCategoryZenHorizonLayouts',
    component: 'sw-cms-block-zen-layout-advanced-grid-6-6',
    previewComponent: 'sw-cms-preview-zen-layout-advanced-grid-6-6',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed',
    },
    slots: {
        'left': 'zen-grid-placeholder',
        'right-top-left': 'zen-grid-placeholder',
        'right-top-right': 'zen-grid-placeholder',
        'right-bottom-left': 'zen-grid-placeholder',
        'right-bottom-right': 'zen-grid-placeholder',
    },
});
