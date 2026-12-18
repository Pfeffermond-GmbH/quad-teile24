import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-layout-simple-8-4',
    label: 'sw-cms.blocks.zenLayouts.simple-8-4.label',
    category: 'blockCategoryZenHorizonLayouts',
    component: 'sw-cms-block-zen-layout-simple-8-4',
    previewComponent: 'sw-cms-preview-zen-layout-simple-8-4',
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
