import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-teaser-grid-3-3-3-3',
    label: 'sw-cms.blocks.zenTeaser.zen-teaser-grid-3-3-3-3.label',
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
                        value: 'bundles/zenitplatformhorizon/administration/static/img/cms/preview-large-5.webp',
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
                        value: 'bundles/zenitplatformhorizon/administration/static/img/cms/preview-large-3.webp',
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
                        value: 'bundles/zenitplatformhorizon/administration/static/img/cms/preview-large-4.webp',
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
                        value: 'bundles/zenitplatformhorizon/administration/static/img/cms/preview-large-8.webp',
                        source: 'default',
                    }
                }
            }
        }
    }
});