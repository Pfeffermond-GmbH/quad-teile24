import './component';
import './preview';

Shopware.Service('cmsService').registerCmsBlock({
    name: 'zen-layout-simple-teaser-reversed',
    label: 'sw-cms.blocks.zenLayouts.simple-teaser-reversed.label',
    category: 'blockCategoryZenHorizonLayouts',
    component: 'sw-cms-block-zen-layout-simple-teaser-reversed',
    previewComponent: 'sw-cms-preview-zen-layout-simple-teaser-reversed',
    defaultConfig: {
        marginBottom: '20px',
        marginTop: '20px',
        marginLeft: null,
        marginRight: null,
        sizingMode: 'boxed',
    },
    slots: {
        left: {
            type: 'zen-teaser',
            default: {
                config: {
                    displayMode: { source: 'static', value: 'cover' },
                },
                data: {
                    media: {
                        value: 'bundles/zenitplatformhorizon/administration/static/img/cms/preview_three_large.webp',
                        source: 'default',
                    },
                },
            },
        },
        'right-top': {
            type: 'zen-teaser',
            default: {
                config: {
                    displayMode: { source: 'static', value: 'cover' },
                },
                data: {
                    media: {
                        value: 'bundles/zenitplatformhorizon/administration/static/img/cms/preview_one_large.webp',
                        source: 'default',
                    },
                },
            },
        },
        'right-bottom': {
            type: 'zen-teaser',
            default: {
                config: {
                    displayMode: { source: 'static', value: 'cover' },
                },
                data: {
                    media: {
                        value: 'bundles/zenitplatformhorizon/administration/static/img/cms/preview_two_large.webp',
                        source: 'default',
                    },
                },
            },
        },
    },
});
