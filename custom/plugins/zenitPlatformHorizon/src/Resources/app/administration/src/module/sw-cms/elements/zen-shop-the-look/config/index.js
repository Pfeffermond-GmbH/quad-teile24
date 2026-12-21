import template from './sw-cms-el-config-zen-shop-the-look.html.twig';
import './sw-cms-el-config-zen-shop-the-look.scss';

import { normalizeHotspots } from '../../../components/zen-hotspot-editor/hotspot';

const { Component } = Shopware;

/**
 * Based on the config of zen-hotspot-image: image, hotspots, appearance and basic settings are the same,
 * shop the look adds texts, the product slider settings and the layout of image and slider.
 */
Component.extend('sw-cms-el-config-zen-shop-the-look', 'sw-cms-el-config-zen-hotspot-image', {
    template,

    inject: ['feature'],

    computed: {
        tabItems() {
            return [
                { label: this.$t('sw-cms.elements.zenHotspotImage.config.tab.content'), name: 'content' },
                { label: this.$t('sw-cms.elements.zenHotspotImage.config.tab.hotspots'), name: 'hotspots' },
                { label: this.$t('sw-cms.elements.zenShopTheLook.config.tab.texts'), name: 'texts' },
                { label: this.$t('sw-cms.elements.zenShopTheLook.config.tab.slider'), name: 'slider' },
                { label: this.$t('sw-cms.elements.zenHotspotImage.config.tab.marker'), name: 'marker' },
                { label: this.$t('sw-cms.elements.zenHotspotImage.config.tab.settings'), name: 'settings' },
            ];
        },

        // every hotspot belongs to a product card of the slider
        hotspotTypes() {
            return ['product'];
        },

        headlineTagOptions() {
            return ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div'].map((tag) => {
                return { value: tag, label: tag };
            });
        },

        textAlignOptions() {
            return [
                { value: 'left', label: this.$t('sw-cms.elements.general.config.label.textAlignLeft') },
                { value: 'center', label: this.$t('sw-cms.elements.general.config.label.textAlignCenter') },
                { value: 'right', label: this.$t('sw-cms.elements.general.config.label.textAlignRight') },
            ];
        },

        // the options of the product slider element
        sliderDisplayModeOptions() {
            return [
                { value: 'standard', label: this.$t('sw-cms.elements.general.config.label.displayModeStandard') },
                { value: 'cover', label: this.$t('sw-cms.elements.general.config.label.displayModeCover') },
                { value: 'contain', label: this.$t('sw-cms.elements.general.config.label.displayModeContain') },
            ];
        },

        sliderBoxLayoutOptions() {
            return [
                { value: 'standard', label: this.$t('sw-cms.elements.productBox.config.label.layoutTypeStandard') },
                { value: 'image', label: this.$t('sw-cms.elements.productBox.config.label.layoutTypeImage') },
                { value: 'minimal', label: this.$t('sw-cms.elements.productBox.config.label.layoutTypeMinimal') },
            ];
        },

        sliderArrowOptions() {
            return [
                { value: 'none', label: this.$t('sw-cms.elements.productSlider.config.label.navigationPositionNone') },
                { value: 'inside', label: this.$t('sw-cms.elements.productSlider.config.label.navigationPositionInside') },
                { value: 'outside', label: this.$t('sw-cms.elements.productSlider.config.label.navigationPositionOutside') },
            ];
        },

        imagePositionOptions() {
            return [
                { value: 'left', label: this.$t('sw-cms.elements.zenShopTheLook.config.options.imageLeft') },
                { value: 'right', label: this.$t('sw-cms.elements.zenShopTheLook.config.options.imageRight') },
            ];
        },

        columnRatioOptions() {
            return [
                { value: '50-50', label: '50 / 50' },
                { value: '60-40', label: '60 / 40' },
                { value: '40-60', label: '40 / 60' },
            ];
        },
    },

    methods: {
        createdComponent() {
            this.initElementConfig('zen-shop-the-look');

            if (!Array.isArray(this.element.config.hotspots.value)) {
                this.element.config.hotspots.value = [];
            }

            normalizeHotspots(this.element.config.hotspots.value, this.hotspotTypes);
        },

        onChangeDescription(value) {
            if (value === this.element.config.description.value) {
                return;
            }

            this.element.config.description.value = value;

            this.$emit('element-update', this.element);
        },
    },
});
