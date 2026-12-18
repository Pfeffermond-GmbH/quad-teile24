import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-grid-24-24-24-24-24',
    label: 'sw-cms.blocks.zenGrids.zen-grid-24-24-24-24-24.label',
    category: 'blockCategoryZenHorizonGrids',
    component: 'sw-cms-block-zen-grid-24-24-24-24-24',
    previewComponent: 'sw-cms-preview-zen-grid-24-24-24-24-24',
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
        col4: 'zen-grid-placeholder',
        col5: 'zen-grid-placeholder',
    }
});