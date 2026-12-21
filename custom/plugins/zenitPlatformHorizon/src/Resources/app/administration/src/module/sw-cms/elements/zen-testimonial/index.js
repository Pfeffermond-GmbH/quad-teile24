import './component';
import './config';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsElement({
    name: 'zen-testimonial',
    label: 'sw-cms.elements.zenTestimonial.label',
    component: 'sw-cms-el-zen-testimonial',
    configComponent: 'sw-cms-el-config-zen-testimonial',
    previewComponent: 'sw-cms-el-preview-zen-testimonial',
    defaultConfig: {
        title: {
            source: 'static',
            value: '',
        },
        titleTag: {
            source: 'static',
            value: 'h2',
        },
        testimonialItems: {
            source: 'static',
            value: [
                {
                    mediaId: null,
                    mediaUrl: null,
                    rating: 5,
                    quote: '<p>Lorem ipsum dolor sit amet, consetetur sadipscing elitr, sed diam nonumy eirmod tempor invidunt ut labore.</p>',
                    name: 'John Doe',
                    subline: '',
                    url: null,
                    newTab: false,
                },
                {
                    mediaId: null,
                    mediaUrl: null,
                    rating: 5,
                    quote: '<p>Lorem ipsum dolor sit amet, consetetur sadipscing elitr, sed diam nonumy eirmod tempor invidunt ut labore.</p>',
                    name: 'Jane Doe',
                    subline: '',
                    url: null,
                    newTab: false,
                },
                {
                    mediaId: null,
                    mediaUrl: null,
                    rating: 5,
                    quote: '<p>Lorem ipsum dolor sit amet, consetetur sadipscing elitr, sed diam nonumy eirmod tempor invidunt ut labore.</p>',
                    name: 'Jack Doe',
                    subline: '',
                    url: null,
                    newTab: false,
                },
            ],
        },
        showAvatar: {
            source: 'static',
            value: true,
        },
        avatarPosition: {
            source: 'static',
            value: 'top',
        },
        avatarBorderRadius: {
            source: 'static',
            value: '50%',
        },
        avatarSize: {
            source: 'static',
            value: '110px',
        },
        textAlign: {
            source: 'static',
            value: 'center',
        },
        showQuotationMarks: {
            source: 'static',
            value: true,
        },
        customColors: {
            source: 'static',
            value: false,
        },
        cardBackground: {
            source: 'static',
            value: '#ffffff',
        },
        fontFamily: {
            source: 'static',
            value: 'base',
        },
        fontSize: {
            source: 'static',
            value: '18px',
        },
        fontWeight: {
            source: 'static',
            value: '400',
        },
        textColor: {
            source: 'static',
            value: '#333333',
        },
        customSpacing: {
            source: 'static',
            value: false,
        },
        cardPadding: {
            source: 'static',
            value: '40px',
        },
        cardBorderRadius: {
            source: 'static',
            value: '6px',
        },
        navigationArrows: {
            source: 'static',
            value: 'outside',
        },
        navigationDots: {
            source: 'static',
            value: true,
        },
        itemsXS: {
            source: 'static',
            value: 1,
        },
        itemsSM: {
            source: 'static',
            value: 1,
        },
        itemsMD: {
            source: 'static',
            value: 3,
        },
        itemsLG: {
            source: 'static',
            value: 3,
        },
        itemsXL: {
            source: 'static',
            value: 3,
        },
        itemsXXL: {
            source: 'static',
            value: 3,
        },
        sliderXS: {
            source: 'static',
            value: true,
        },
        sliderSM: {
            source: 'static',
            value: true,
        },
        sliderMD: {
            source: 'static',
            value: true,
        },
        sliderLG: {
            source: 'static',
            value: true,
        },
        sliderXL: {
            source: 'static',
            value: true,
        },
        sliderXXL: {
            source: 'static',
            value: true,
        },
        gutter: {
            source: 'static',
            value: '40px',
        },
        speed: {
            source: 'static',
            value: 500,
        },
        autoplay: {
            source: 'static',
            value: false,
        },
        autoplayTimeout: {
            source: 'static',
            value: 5000,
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
