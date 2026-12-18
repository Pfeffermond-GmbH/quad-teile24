import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-layout-simple',
    label: 'sw-cms.blocks.zenLayouts.simple.label',
    category: 'blockCategoryZenHorizonLayouts',
    component: 'sw-cms-block-zen-layout-simple',
    previewComponent: 'sw-cms-preview-zen-layout-simple',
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
