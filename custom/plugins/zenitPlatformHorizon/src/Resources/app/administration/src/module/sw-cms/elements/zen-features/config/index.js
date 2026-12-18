import template from './sw-cms-el-config-zen-features.html.twig';
import './sw-cms-el-config-zen-features.scss';
import {iconSVG} from "../icon";

const { Component, Mixin } = Shopware;

Component.register('sw-cms-el-config-zen-features', {
    template,

    emits: ['element-update'],

    mixins: [
        Mixin.getByName('cms-element')
    ],

    data() {
        return {
            activeTabItem: null,
        };
    },

    computed: {
        tabItems() {
            return [
                { label: this.$t('sw-cms.elements.zenFeatures.config.tab.content'), name: 'content' },
                { label: this.$t('sw-cms.elements.zenFeatures.config.tab.settings'), name: 'settings' },
            ];
        },

        defaultTabItem() {
            return this.tabItems[0].name;
        },

        featureIconOptions() {
            return [
                { value: 'none', label: this.$t('sw-cms.elements.zenFeatures.config.content.options.none') },
                { value: 'address', label: 'address' },
                { value: 'alert', label: 'alert' },
                { value: 'arrow-360-left', label: 'arrow-360-left' },
                { value: 'arrow-360-right', label: 'arrow-360-right' },
                { value: 'avatar', label: 'avatar' },
                { value: 'avatar-multiple', label: 'avatar-multiple' },
                { value: 'bag', label: 'bag' },
                { value: 'bag-product', label: 'bag-product' },
                { value: 'basket', label: 'basket' },
                { value: 'bell-bell', label: 'bell-bell' },
                { value: 'blocked', label: 'blocked' },
                { value: 'bookmark', label: 'bookmark' },
                { value: 'briefcase', label: 'briefcase' },
                { value: 'browser', label: 'browser' },
                { value: 'calendar', label: 'calendar' },
                { value: 'cart', label: 'cart' },
                { value: 'chart', label: 'chart' },
                { value: 'chart-bar', label: 'chart-bar' },
                { value: 'chart-bar-filled', label: 'chart-bar-filled' },
                { value: 'chart-bar-pie', label: 'chart-bar-pie' },
                { value: 'chart-sales', label: 'chart-sales' },
                { value: 'checkmark', label: 'checkmark' },
                { value: 'checkmark-block', label: 'checkmark-block' },
                { value: 'checkmark-circle', label: 'checkmark-circle' },
                { value: 'checkmark-wide', label: 'checkmark-wide' },
                { value: 'checkmark-wide-block', label: 'checkmark-wide-block' },
                { value: 'circle', label: 'circle' },
                { value: 'circle-download', label: 'circle-download' },
                { value: 'circle-upload', label: 'circle-upload' },
                { value: 'clock', label: 'clock' },
                { value: 'cloud-download', label: 'cloud-download' },
                { value: 'cloud-upload', label: 'cloud-upload' },
                { value: 'cockpit', label: 'cockpit' },
                { value: 'code', label: 'code' },
                { value: 'database', label: 'database' },
                { value: 'desktop', label: 'desktop' },
                { value: 'duplicate', label: 'duplicate' },
                { value: 'emoji', label: 'emoji' },
                { value: 'envelope', label: 'envelope' },
                { value: 'error', label: 'error' },
                { value: 'euro', label: 'euro' },
                { value: 'eye-crossed', label: 'eye-crossed' },
                { value: 'eye-open', label: 'eye-open' },
                { value: 'file', label: 'file' },
                { value: 'filter', label: 'filter' },
                { value: 'flag', label: 'flag' },
                { value: 'globe', label: 'globe' },
                { value: 'gps', label: 'gps' },
                { value: 'graduate-cap', label: 'graduate-cap' },
                { value: 'headset', label: 'headset' },
                { value: 'heart', label: 'heart' },
                { value: 'heart-fill', label: 'heart-fill' },
                { value: 'help', label: 'help' },
                { value: 'history', label: 'history' },
                { value: 'home', label: 'home' },
                { value: 'hourglass', label: 'hourglass' },
                { value: 'image', label: 'image' },
                { value: 'infinity', label: 'infinity' },
                { value: 'info', label: 'info' },
                { value: 'lab-flask', label: 'lab-flask' },
                { value: 'laptop', label: 'laptop' },
                { value: 'lightbulb', label: 'lightbulb' },
                { value: 'link', label: 'link' },
                { value: 'lock-closed', label: 'lock-closed' },
                { value: 'lock-fingerprint', label: 'lock-fingerprint' },
                { value: 'lock-key', label: 'lock-key' },
                { value: 'lock-open', label: 'lock-open' },
                { value: 'log-in', label: 'log-in' },
                { value: 'log-out', label: 'log-out' },
                { value: 'map', label: 'map' },
                { value: 'marker', label: 'marker' },
                { value: 'marketing', label: 'marketing' },
                { value: 'minus', label: 'minus' },
                { value: 'minus-block', label: 'minus-block' },
                { value: 'minus-circle', label: 'minus-circle' },
                { value: 'minus-wide', label: 'minus-wide' },
                { value: 'mobile', label: 'mobile' },
                { value: 'money-card', label: 'money-card' },
                { value: 'money-cash', label: 'money-cash' },
                { value: 'money-wallet', label: 'money-wallet' },
                { value: 'moon', label: 'moon' },
                { value: 'package-closed', label: 'package-closed' },
                { value: 'package-gift', label: 'package-gift' },
                { value: 'package-open', label: 'package-open' },
                { value: 'paper-pencil', label: 'paper-pencil' },
                { value: 'paper-pencil-signed', label: 'paper-pencil-signed' },
                { value: 'paperclip', label: 'paperclip' },
                { value: 'paperplane', label: 'paperplane' },
                { value: 'pencil-brush', label: 'pencil-brush' },
                { value: 'plus', label: 'plus' },
                { value: 'plus-block', label: 'plus-block' },
                { value: 'plus-circle', label: 'plus-circle' },
                { value: 'plus-wide', label: 'plus-wide' },
                { value: 'printer', label: 'printer' },
                { value: 'products', label: 'products' },
                { value: 'pulse', label: 'pulse' },
                { value: 'quote', label: 'quote' },
                { value: 'recycle', label: 'recycle' },
                { value: 'rocket', label: 'rocket' },
                { value: 'rule', label: 'rule' },
                { value: 'ruler-pencil', label: 'ruler-pencil' },
                { value: 'save', label: 'save' },
                { value: 'search', label: 'search' },
                { value: 'settings', label: 'settings' },
                { value: 'shield', label: 'shield' },
                { value: 'shop', label: 'shop' },
                { value: 'speech-bubble', label: 'speech-bubble' },
                { value: 'speech-bubbles', label: 'speech-bubbles' },
                { value: 'sparkles', label: 'sparkles' },
                { value: 'star', label: 'star' },
                { value: 'star-half', label: 'star-half' },
                { value: 'sun', label: 'sun' },
                { value: 'sync', label: 'sync' },
                { value: 'tablet', label: 'tablet' },
                { value: 'tags', label: 'tags' },
                { value: 'thumb-up', label: 'thumb-up' },
                { value: 'thumb-down', label: 'thumb-down' },
                { value: 'tools', label: 'tools' },
                { value: 'trophy', label: 'trophy' },
                { value: 'truck', label: 'truck' },
                { value: 'variants', label: 'variants' },
                { value: 'x', label: 'x' },
                { value: 'x-block', label: 'x-block' },
                { value: 'x-circle', label: 'x-circle' },
                { value: 'x-wide', label: 'x-wide' },
            ];
        },

        appearanceOptions() {
            return [
                { value: 'iconsLeft', label: this.$t('sw-cms.elements.zenFeatures.config.settings.options.iconsLeft') },
                { value: 'iconsTop', label: this.$t('sw-cms.elements.zenFeatures.config.settings.options.iconsTop') },
            ];
        },

        alignmentOptions() {
            return [
                { value: 'start', label: this.$t('sw-cms.elements.zenFeatures.config.settings.options.alignStart') },
                { value: 'center', label: this.$t('sw-cms.elements.zenFeatures.config.settings.options.alignCenter') },
                { value: 'end', label: this.$t('sw-cms.elements.zenFeatures.config.settings.options.alignEnd') },
            ];
        },

        fontFamilyOptions() {
            return [
                { value: 'base', label: this.$t('sw-cms.elements.zenFeatures.config.settings.options.fontFamilyBase') },
                { value: 'headline', label: this.$t('sw-cms.elements.zenFeatures.config.settings.options.fontFamilyHeadline') },
            ];
        },

        fontWeightOptions() {
            return [
                { value: '100', label: this.$t('sw-cms.elements.zenFeatures.config.settings.options.fw100') },
                { value: '200', label: this.$t('sw-cms.elements.zenFeatures.config.settings.options.fw200') },
                { value: '300', label: this.$t('sw-cms.elements.zenFeatures.config.settings.options.fw300') },
                { value: '400', label: this.$t('sw-cms.elements.zenFeatures.config.settings.options.fw400') },
                { value: '500', label: this.$t('sw-cms.elements.zenFeatures.config.settings.options.fw500') },
                { value: '600', label: this.$t('sw-cms.elements.zenFeatures.config.settings.options.fw600') },
                { value: '700', label: this.$t('sw-cms.elements.zenFeatures.config.settings.options.fw700') },
                { value: '800', label: this.$t('sw-cms.elements.zenFeatures.config.settings.options.fw800') },
                { value: '900', label: this.$t('sw-cms.elements.zenFeatures.config.settings.options.fw900') },
            ];
        },

        textAlignmentOptions() {
            return [
                { value: 'start', label: this.$t('sw-cms.elements.zenFeatures.config.settings.options.textAlignStart') },
                { value: 'center', label: this.$t('sw-cms.elements.zenFeatures.config.settings.options.textAlignCenter') },
                { value: 'end', label: this.$t('sw-cms.elements.zenFeatures.config.settings.options.textAlignEnd') },
            ];
        },
    },

    created() {
        this.createdComponent();
    },

    mounted() {
        // Set first item as active
        this.activeTabItem = this.tabItems[0].name;
    },

    methods: {
        createdComponent() {
            this.initElementConfig('zen-features');
        },

        setActiveTabItem(item) {
            this.$emit('new-item-active', item);
            this.activeTabItem = item;
        },

        getIconSVG(icon) {
            return iconSVG(icon);
        }
    }
});
