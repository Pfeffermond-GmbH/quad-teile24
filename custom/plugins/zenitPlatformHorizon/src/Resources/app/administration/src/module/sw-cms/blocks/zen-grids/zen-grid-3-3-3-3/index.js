import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-grid-3-3-3-3',
    label: 'sw-cms.blocks.zenGrids.zen-grid-3-3-3-3.label',
    category: 'blockCategoryZenHorizonGrids',
    component: 'sw-cms-block-zen-grid-3-3-3-3',
    previewComponent: 'sw-cms-preview-zen-grid-3-3-3-3',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed'
    },
    slots: {
        col1: 'zen-grid-placeholder',
        col2: 'zen-grid-placeholder',
        col3: 'zen-grid-placeholder',
        col4: 'zen-grid-placeholder'
    }
});