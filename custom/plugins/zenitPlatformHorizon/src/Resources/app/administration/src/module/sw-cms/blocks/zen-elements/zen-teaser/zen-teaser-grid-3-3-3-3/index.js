import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-teaser-grid-3-3-3-3',
    label: 'sw-cms.blocks.zen-teaser-grid-3-3-3-3.label',
    category: 'blockCategoryZenHorizonElements',
    component: 'sw-cms-block-zen-teaser-grid-3-3-3-3',
    previewComponent: 'sw-cms-preview-zen-teaser-grid-3-3-3-3',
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
                        value: 'bundles/zenitplatformhorizon/administration/static/img/cms/preview_one_large.webp',
                        source: 'default',
                    }
                }
            }
        },
        col2: {
            type: 'zen-teaser',
            default: {
                data: {
                    media: {
                        value: 'bundles/zenitplatformhorizon/administration/static/img/cms/preview_two_large.webp',
                        source: 'default',
                    }
                }
            }
        },
        col3: {
            type: 'zen-teaser',
            default: {
                data: {
                    media: {
                        value: 'bundles/zenitplatformhorizon/administration/static/img/cms/preview_three_large.webp',
                        source: 'default',
                    }
                }
            }
        },
        col4: {
            type: 'zen-teaser',
            default: {
                data: {
                    media: {
                        value: 'bundles/zenitplatformhorizon/administration/static/img/cms/preview_four_large.webp',
                        source: 'default',
                    }
                }
            }
        }
    }
});