import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-layout-advanced-grid-5-7-reversed',
    label: 'sw-cms.blocks.zenLayouts.advanced-grid-5-7-reversed.label',
    category: 'blockCategoryZenHorizonLayouts',
    component: 'sw-cms-block-zen-layout-advanced-grid-5-7-reversed',
    previewComponent: 'sw-cms-preview-zen-layout-advanced-grid-5-7-reversed',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed',
    },
    slots: {
        'left-top': 'zen-grid-placeholder',
        'left-bottom-left': 'zen-grid-placeholder',
        'left-bottom-right': 'zen-grid-placeholder',
        'right': 'zen-grid-placeholder',
    },
});
