import template from './sw-cms-el-config-zen-features.html.twig';
import './sw-cms-el-config-zen-features.scss';
import {iconSVG} from "../icon";
import { ICON_NAMES } from "../../../constant/icons";

const { Component, Mixin } = Shopware;

/**
 * Upper limit of the list. The features are stored in fixed feature1..n fields instead of
 * an array, so the maximum is bound to the amount of fields the defaultConfig declares.
 */
const MAX_FEATURES = 12;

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
            const options = ICON_NAMES.map((icon) => {
                return { value: icon, label: icon };
            });

            return [
                { value: 'none', label: this.$t('sw-cms.elements.zenFeatures.config.content.options.none') },
                ...options,
            ];
        },

        featureIndexes() {
            const count = parseInt(this.element.config.count.value, 10) || 4;

            return Array.from({ length: count }, (item, index) => index + 1);
        },

        maxFeatures() {
            return MAX_FEATURES;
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

        onAddFeature() {
            if (this.featureIndexes.length >= MAX_FEATURES) {
                return;
            }

            this.element.config.count.value = this.featureIndexes.length + 1;

            this.$emit('element-update', this.element);
        },

        onRemoveFeature(index) {
            const count = this.featureIndexes.length;

            if (count <= 1) {
                return;
            }

            // pull the following features up one slot, so the list closes the gap
            for (let i = index; i < count; i += 1) {
                this.copyFeature(i + 1, i);
            }

            this.resetFeature(count);

            this.element.config.count.value = count - 1;

            this.$emit('element-update', this.element);
        },

        // the features live in fixed feature1..n fields instead of an array, so sorting
        // swaps the stored values between two slots and leaves the field names untouched
        onMoveFeature(index, offset) {
            const target = index + offset;

            if (target < 1 || target > this.featureIndexes.length) {
                return;
            }

            this.featureFields(index).forEach((field, position) => {
                const neighbour = this.featureFields(target)[position];

                if (!field || !neighbour) {
                    return;
                }

                const carry = field.value;

                field.value = neighbour.value;
                neighbour.value = carry;
            });

            this.$emit('element-update', this.element);
        },

        copyFeature(from, to) {
            this.featureFields(from).forEach((field, position) => {
                const target = this.featureFields(to)[position];

                if (field && target) {
                    target.value = field.value;
                }
            });
        },

        resetFeature(index) {
            const [text, icon] = this.featureFields(index);

            if (text) {
                text.value = '';
            }

            if (icon) {
                icon.value = 'checkmark';
            }
        },

        featureFields(index) {
            return [
                this.element.config[`feature${index}`],
                this.element.config[`feature${index}Icon`],
            ];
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
