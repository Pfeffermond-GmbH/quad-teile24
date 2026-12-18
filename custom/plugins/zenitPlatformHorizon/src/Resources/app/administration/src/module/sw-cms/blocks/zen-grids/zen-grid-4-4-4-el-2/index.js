import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-grid-4-4-4-el-2',
    label: 'sw-cms.blocks.zenGrids.zen-grid-4-4-4-el-2.label',
    category: 'blockCategoryZenHorizonGrids',
    component: 'sw-cms-block-zen-grid-4-4-4-el-2',
    previewComponent: 'sw-cms-preview-zen-grid-4-4-4-el-2',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed',
    },
    slots: {
        'col1row1': 'zen-grid-placeholder',
        'col1row2': 'zen-grid-placeholder',
        'col2row1': 'zen-grid-placeholder',
        'col2row2': 'zen-grid-placeholder',
        'col3row1': 'zen-grid-placeholder',
        'col3row2': 'zen-grid-placeholder',
    },
});
