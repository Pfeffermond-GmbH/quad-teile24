import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-grid-3-9',
    label: 'sw-cms.blocks.zenGrids.zen-grid-3-9.label',
    category: 'blockCategoryZenHorizonGrids',
    component: 'sw-cms-block-zen-grid-3-9',
    previewComponent: 'sw-cms-preview-zen-grid-3-9',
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