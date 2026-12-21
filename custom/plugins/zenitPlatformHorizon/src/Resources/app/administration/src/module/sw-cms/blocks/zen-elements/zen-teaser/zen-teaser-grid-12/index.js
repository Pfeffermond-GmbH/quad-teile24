import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-teaser-grid-12',
    label: 'sw-cms.blocks.zenTeaser.zen-teaser-grid-12.label',
    category: 'blockCategoryZenHorizonElements',
    component: 'sw-cms-block-zen-teaser-grid-12',
    previewComponent: 'sw-cms-preview-zen-teaser-grid-12',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed'
    },
    slots: {
        col1: {
            type: 'zen-teaser',
            default: {
                data: {
                    media: {
                        value: 'bundles/zenitplatformhorizon/administration/static/img/cms/preview-large-5.webp',
                        source: 'default',
                    }
                }
            }
        }
    }
});