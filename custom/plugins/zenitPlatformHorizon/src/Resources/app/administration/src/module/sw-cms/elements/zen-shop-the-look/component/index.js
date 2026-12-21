import template from './sw-cms-el-zen-shop-the-look.html.twig';
import './sw-cms-el-zen-shop-the-look.scss';

import { normalizeHotspots } from '../../../components/zen-hotspot-editor/hotspot';

const { Component } = Shopware;

/**
 * The image with the spots is rendered by sw-cms-el-zen-hotspot-image, next to it the texts
 * and placeholders for the product cards of the slider are shown.
 */
Component.extend('sw-cms-el-zen-shop-the-look', 'sw-cms-el-zen-hotspot-image', {
    template,

    computed: {
        layoutClasses() {
            return [
                `is--image-${this.element.config.imagePosition.value || 'left'}`,
                `is--ratio-${this.element.config.columnRatio.value || '50-50'}`,
            ];
        },

        headlineTag() {
            return this.element.config.headlineTag.value || 'h2';
        },

        contentStyles() {
            return {
                'text-align': this.element.config.textAlign.value || 'left',
            };
        },

    },

    data() {
        return {
            sliderElement: null,
        };
    },

    methods: {
        createdComponent() {
            this.initElementConfig('zen-shop-the-look');
            this.initElementData('zen-shop-the-look');

            if (!Array.isArray(this.element.config.hotspots.value)) {
                this.element.config.hotspots.value = [];
            }

            normalizeHotspots(this.element.config.hotspots.value, ['product']);

            this.createSliderElement();
        },

        /**
         * The product slider of the core renders the preview of the slider. It gets an element of its own,
         * whose config fields are the slider fields of this element, so changes are shown at once.
         * Without products it shows its demo product boxes.
         */
        createSliderElement() {
            const config = this.element.config;

            this.sliderElement = {
                type: 'product-slider',
                config: {
                    title: { source: 'static', value: '' },
                    boxLayout: config.sliderBoxLayout,
                    displayMode: config.sliderDisplayMode,
                    navigationArrows: config.sliderNavigationArrows,
                    border: config.sliderBorder,
                    elMinWidth: config.sliderElMinWidth,
                    verticalAlign: { source: 'static', value: null },
                },
                data: null,
            };
        },
    },
});
