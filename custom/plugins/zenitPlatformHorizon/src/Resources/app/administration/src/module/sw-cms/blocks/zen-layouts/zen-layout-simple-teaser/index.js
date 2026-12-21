import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-layout-simple-teaser',
    label: 'sw-cms.blocks.zenLayouts.simple-teaser.label',
    category: 'blockCategoryZenHorizonLayouts',
    component: 'sw-cms-block-zen-layout-simple-teaser',
    previewComponent: 'sw-cms-preview-zen-layout-simple-teaser',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed',
    },
    slots: {
        'left-top': {
            type: 'zen-teaser',
            default: {
                config: {
                    displayMode: { source: 'static', value: 'cover' },
                },
                data: {
                    media: {
                        value: 'bundles/zenitplatformhorizon/administration/static/img/cms/preview-large-5.webp',
                        source: 'default',
                    },
                },
            },
        },
        'left-bottom': {
            type: 'zen-teaser',
            default: {
                config: {
                    displayMode: { source: 'static', value: 'cover' },
                },
                data: {
                    media: {
                        value: 'bundles/zenitplatformhorizon/administration/static/img/cms/preview-large-2.webp',
                        source: 'default',
                    },
                },
            },
        },
        right: {
            type: 'zen-teaser',
            default: {
                config: {
                    displayMode: { source: 'static', value: 'cover' },
                },
                data: {
                    media: {
                        value: 'bundles/zenitplatformhorizon/administration/static/img/cms/preview-large-7.webp',
                        source: 'default',
                    },
                },
            },
        },
    },
});
