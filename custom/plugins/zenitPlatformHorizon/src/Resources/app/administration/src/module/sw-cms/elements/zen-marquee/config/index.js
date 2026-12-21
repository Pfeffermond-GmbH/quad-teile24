import template from './sw-cms-el-config-zen-marquee.html.twig';
import './sw-cms-el-config-zen-marquee.scss';

import { iconSVG } from '../../zen-features/icon';
import { ICON_NAMES } from '../../../constant/icons';

const { Component, Mixin } = Shopware;

Component.register('sw-cms-el-config-zen-marquee', {
    template,

    emits: ['element-update'],

    mixins: [
        Mixin.getByName('cms-element'),
    ],

    data() {
        return {
            activeTabItem: null,
        };
    },

    computed: {
        tabItems() {
            return [
                { label: this.$t('sw-cms.elements.zenMarquee.config.tab.content'), name: 'content' },
                { label: this.$t('sw-cms.elements.zenMarquee.config.tab.settings'), name: 'settings' },
            ];
        },

        defaultTabItem() {
            return this.tabItems[0].name;
        },

        items() {
            if (this.element.config && this.element.config.marqueeItems && Array.isArray(this.element.config.marqueeItems.value)) {
                return this.element.config.marqueeItems.value;
            }

            return [];
        },

        iconOptions() {
            const options = ICON_NAMES.map((icon) => {
                return { value: icon, label: icon };
            });

            return [
                { value: 'none', label: this.$t('sw-cms.elements.zenMarquee.config.content.options.none') },
                ...options,
            ];
        },

        directionOptions() {
            return [
                { value: 'left', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.directionLeft') },
                { value: 'right', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.directionRight') },
            ];
        },

        verticalAlignOptions() {
            return [
                { value: 'flex-start', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.verticalAlignTop') },
                { value: 'center', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.verticalAlignCenter') },
                { value: 'flex-end', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.verticalAlignBottom') },
            ];
        },

        fontFamilyOptions() {
            return [
                { value: 'base', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.fontFamilyBase') },
                { value: 'headline', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.fontFamilyHeadline') },
            ];
        },

        fontWeightOptions() {
            return [
                { value: '100', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.fw100') },
                { value: '200', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.fw200') },
                { value: '300', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.fw300') },
                { value: '400', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.fw400') },
                { value: '500', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.fw500') },
                { value: '600', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.fw600') },
                { value: '700', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.fw700') },
                { value: '800', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.fw800') },
                { value: '900', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.fw900') },
            ];
        },

        textTransformOptions() {
            return [
                { value: 'none', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.textTransformNone') },
                { value: 'uppercase', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.textTransformUppercase') },
                { value: 'lowercase', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.textTransformLowercase') },
                { value: 'capitalize', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.textTransformCapitalize') },
            ];
        },

        textStyleOptions() {
            return [
                { value: 'fill', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.textStyleFill') },
                { value: 'outline', label: this.$t('sw-cms.elements.zenMarquee.config.settings.options.textStyleOutline') },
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
            this.initElementConfig('zen-marquee');

            // the item list is the only array based config value and must never be undefined
            if (!Array.isArray(this.element.config.marqueeItems.value)) {
                this.element.config.marqueeItems.value = [];
            }
        },

        onChangeBackBand() {
            // the crossing effect is only recognisable with opposing angles, so a pair is
            // preset as long as the back angle has not been set by the user yet
            if (this.element.config.backBand.value && !parseInt(this.element.config.backAngle.value, 10)) {
                const angle = parseInt(this.element.config.angle.value, 10) || 0;

                this.element.config.angle.value = angle || -3;
                this.element.config.backAngle.value = angle ? angle * -1 : 3;
            }

            this.$emit('element-update', this.element);
        },

        setActiveTabItem(item) {
            this.$emit('new-item-active', item);
            this.activeTabItem = item;
        },

        onAddItem() {
            this.items.push({
                text: '',
                icon: 'none',
                url: null,
                newTab: false,
            });

            this.$emit('element-update', this.element);
        },

        onRemoveItem(index) {
            this.items.splice(index, 1);

            this.$emit('element-update', this.element);
        },

        onMoveItem(index, offset) {
            const target = index + offset;

            if (target < 0 || target > this.items.length - 1) {
                return;
            }

            const item = this.items.splice(index, 1)[0];
            this.items.splice(target, 0, item);

            this.$emit('element-update', this.element);
        },

        getIconSVG(icon) {
            return iconSVG(icon);
        },
    },
});
