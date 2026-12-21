import './component';
import './config';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsElement({
    name: 'zen-accordion',
    label: 'sw-cms.elements.zenAccordion.label',
    component: 'sw-cms-el-zen-accordion',
    configComponent: 'sw-cms-el-config-zen-accordion',
    previewComponent: 'sw-cms-el-preview-zen-accordion',
    defaultConfig: {
        headline: {
            source: 'static',
            value: '',
        },
        headlineTag: {
            source: 'static',
            value: 'h2',
        },
        accordionItems: {
            source: 'static',
            value: [
                {
                    title: 'Lorem ipsum dolor sit amet?',
                    content: '<p>Lorem ipsum dolor sit amet, consetetur sadipscing elitr, sed diam nonumy eirmod tempor invidunt ut labore et dolore magna aliquyam erat.</p>',
                    icon: 'none',
                    anchor: '',
                    expanded: true,
                },
                {
                    title: 'Consetetur sadipscing elitr?',
                    content: '<p>At vero eos et accusam et justo duo dolores et ea rebum. Stet clita kasd gubergren, no sea takimata sanctus est.</p>',
                    icon: 'none',
                    anchor: '',
                    expanded: false,
                },
                {
                    title: 'Sed diam nonumy eirmod tempor?',
                    content: '<p>Duis autem vel eum iriure dolor in hendrerit in vulputate velit esse molestie consequat.</p>',
                    icon: 'none',
                    anchor: '',
                    expanded: false,
                },
            ],
        },
        titleTag: {
            source: 'static',
            value: 'h3',
        },
        displayMode: {
            source: 'static',
            value: 'single',
        },
        faqSchema: {
            source: 'static',
            value: false,
        },
        style: {
            source: 'static',
            value: 'filled',
        },
        customColors: {
            source: 'static',
            value: false,
        },
        titleColor: {
            source: 'static',
            value: '#212529',
        },
        titleBackgroundColor: {
            source: 'static',
            value: '#f4f5f7',
        },
        titleActiveColor: {
            source: 'static',
            value: '#212529',
        },
        titleActiveBackgroundColor: {
            source: 'static',
            value: '#e8ebef',
        },
        contentColor: {
            source: 'static',
            value: '#495057',
        },
        contentBackgroundColor: {
            source: 'static',
            value: 'rgba(255, 255, 255, 0)',
        },
        borderColor: {
            source: 'static',
            value: '#e1e4e8',
        },
        customSpacing: {
            source: 'static',
            value: false,
        },
        borderRadius: {
            source: 'static',
            value: '6px',
        },
        itemSpacing: {
            source: 'static',
            value: '8px',
        },
        customTypography: {
            source: 'static',
            value: false,
        },
        fontFamily: {
            source: 'static',
            value: 'base',
        },
        fontSize: {
            source: 'static',
            value: '16px',
        },
        fontWeight: {
            source: 'static',
            value: '600',
        },
        textTransform: {
            source: 'static',
            value: 'none',
        },
        iconSize: {
            source: 'static',
            value: '20px',
        },
        iconColor: {
            source: 'static',
            value: '#212529',
        },
        verticalAlign: {
            source: 'static',
            value: null,
        },
        customClasses: {
            source: 'static',
            value: null,
        },
    },
});
