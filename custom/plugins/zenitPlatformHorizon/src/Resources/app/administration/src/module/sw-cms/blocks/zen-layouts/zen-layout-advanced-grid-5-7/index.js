import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-layout-advanced-grid-5-7',
    label: 'sw-cms.blocks.zenLayouts.advanced-grid-5-7.label',
    category: 'blockCategoryZenHorizonLayouts',
    component: 'sw-cms-block-zen-layout-advanced-grid-5-7',
    previewComponent: 'sw-cms-preview-zen-layout-advanced-grid-5-7',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed',
    },
    slots: {
        'left': 'zen-grid-placeholder',
        'right-top': 'zen-grid-placeholder',
        'right-bottom-left': 'zen-grid-placeholder',
        'right-bottom-right': 'zen-grid-placeholder',
    },
});
