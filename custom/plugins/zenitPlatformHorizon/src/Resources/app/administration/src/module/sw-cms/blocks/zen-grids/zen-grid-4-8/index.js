import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-grid-4-8',
    label: 'sw-cms.blocks.zenGrids.zen-grid-4-8.label',
    category: 'blockCategoryZenHorizonGrids',
    component: 'sw-cms-block-zen-grid-4-8',
    previewComponent: 'sw-cms-preview-zen-grid-4-8',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed'
    },
    slots: {
        col1: 'zen-grid-placeholder',
        col2: 'zen-grid-placeholder'
    }
});