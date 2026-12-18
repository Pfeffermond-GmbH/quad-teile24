import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-layout-simple-4-8',
    label: 'sw-cms.blocks.zenLayouts.simple-4-8.label',
    category: 'blockCategoryZenHorizonLayouts',
    component: 'sw-cms-block-zen-layout-simple-4-8',
    previewComponent: 'sw-cms-preview-zen-layout-simple-4-8',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed',
    },
    slots: {
        'left-top': 'zen-grid-placeholder',
        'left-bottom': 'zen-grid-placeholder',
        right: 'zen-grid-placeholder',
    },
});
