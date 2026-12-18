import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-layout-simple-reversed',
    label: 'sw-cms.blocks.zenLayouts.simple-reversed.label',
    category: 'blockCategoryZenHorizonLayouts',
    component: 'sw-cms-block-zen-layout-simple-reversed',
    previewComponent: 'sw-cms-preview-zen-layout-simple-reversed',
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
