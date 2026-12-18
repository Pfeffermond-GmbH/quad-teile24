import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-grid-12',
    label: 'sw-cms.blocks.zenGrids.zen-grid-12.label',
    category: 'blockCategoryZenHorizonGrids',
    component: 'sw-cms-block-zen-grid-12',
    previewComponent: 'sw-cms-preview-zen-grid-12',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed'
    },
    slots: {
        col1: 'zen-grid-placeholder'
    }
});