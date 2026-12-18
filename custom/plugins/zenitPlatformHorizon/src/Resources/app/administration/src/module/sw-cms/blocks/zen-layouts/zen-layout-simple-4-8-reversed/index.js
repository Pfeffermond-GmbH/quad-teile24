import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-layout-simple-4-8-reversed',
    label: 'sw-cms.blocks.zenLayouts.simple-4-8-reversed.label',
    category: 'blockCategoryZenHorizonLayouts',
    component: 'sw-cms-block-zen-layout-simple-4-8-reversed',
    previewComponent: 'sw-cms-preview-zen-layout-simple-4-8-reversed',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed',
    },
    slots: {
        left: 'zen-grid-placeholder',
        'right-top': 'zen-grid-placeholder',
        'right-bottom': 'zen-grid-placeholder',
    },
});
