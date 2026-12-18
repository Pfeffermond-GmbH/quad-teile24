import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-category-listing',
    label: 'sw-cms.blocks.zen-category-listing.label',
    category: 'blockCategoryZenHorizonListing',
    component: 'sw-cms-block-zen-category-listing',
    previewComponent: 'sw-cms-preview-zen-category-listing',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed'
    },
    slots: {
        content: 'zen-category-listing',
    }
});