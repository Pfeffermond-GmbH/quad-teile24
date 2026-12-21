import template from './sw-cms-el-zen-marquee.html.twig';
import './sw-cms-el-zen-marquee.scss';

import { iconSVG } from '../../zen-features/icon';

const { Component, Mixin } = Shopware;

const GROUP_COPIES = 8;

Component.register('sw-cms-el-zen-marquee', {
    template,

    emits: ['element-update'],

    mixins: [
        Mixin.getByName('cms-element'),
    ],

    data() {
        return {
            groupCopies: GROUP_COPIES,
            frontShift: 0,
            backShift: 0,
            frontDuration: 20,
            backDuration: 20,
        };
    },

    computed: {
        config() {
            return this.element.config;
        },

        items() {
            if (!Array.isArray(this.config.marqueeItems.value)) {
                return [];
            }

            return this.config.marqueeItems.value.filter((item) => item && item.text);
        },

        separator() {
            return this.config.separator.value;
        },

        hasBackBand() {
            return !!this.config.backBand.value;
        },

        elemStyles() {
            const styles = {
                '--zen-cms-marquee-font-size-max': this.config.fontSize.value || '40px',
                '--zen-cms-marquee-item-spacing': this.config.itemSpacing.value || '0px',
                '--zen-cms-marquee-band-padding': this.config.bandPadding.value || '0px',
                '--zen-cms-marquee-font-weight': this.config.fontWeight.value,
                '--zen-cms-marquee-letter-spacing': this.config.letterSpacing.value || '0px',
                '--zen-cms-marquee-text-transform': this.config.textTransform.value,
                '--zen-cms-marquee-outline-width': this.config.outlineWidth.value || '1px',
                'justify-content': this.config.verticalAlign.value,
            };

            if (this.config.border.value) {
                styles['--zen-cms-marquee-border-width'] = this.config.borderWidth.value || '1px';
                styles['--zen-cms-marquee-border-color'] = this.config.borderColor.value;
            }

            if (this.config.fadeEdges.value) {
                styles['--zen-cms-marquee-fade-width'] = this.config.fadeWidth.value || '0px';
            }

            return styles;
        },

        frontBandStyles() {
            return {
                '--zen-cms-marquee-angle': `${parseInt(this.config.angle.value, 10) || 0}deg`,
                '--zen-cms-marquee-background': this.config.backgroundColor.value,
                '--zen-cms-marquee-color': this.config.textColor.value,
                '--zen-cms-marquee-icon-color': this.config.iconColor.value,
                '--zen-cms-marquee-shift': `${this.frontShift}px`,
                '--zen-cms-marquee-duration': `${this.frontDuration}s`,
            };
        },

        backBandStyles() {
            return {
                '--zen-cms-marquee-angle': `${parseInt(this.config.backAngle.value, 10) || 0}deg`,
                '--zen-cms-marquee-background': this.config.backBackgroundColor.value,
                '--zen-cms-marquee-color': this.config.backTextColor.value,
                '--zen-cms-marquee-icon-color': this.config.backTextColor.value,
                '--zen-cms-marquee-shift': `${this.backShift}px`,
                '--zen-cms-marquee-duration': `${this.backDuration}s`,
                opacity: this.config.backOpacity.value || null,
                'margin-top': this.config.backOffset.value || null,
            };
        },

        elemClasses() {
            return [
                `zen-font-family-${this.config.fontFamily.value}`,
                `is-direction-${this.config.direction.value}`,
                this.hasBackBand ? `is-back-direction-${this.config.backDirection.value}` : null,
                this.config.textStyle.value === 'outline' ? 'is-text-outline' : null,
                this.config.border.value ? 'has-border' : null,
                this.config.fadeEdges.value ? 'has-fade-edges' : null,
                this.config.verticalAlign.value ? 'has-vertical-alignment' : null,
                this.config.customClasses.value,
            ].filter((cssClass) => !!cssClass);
        },
    },

    created() {
        this.createdComponent();
    },

    watch: {
        // the rendered group width changes with almost every config value, so remeasure
        // once the editor has applied the change to the dom
        element: {
            deep: true,
            handler() {
                this.$nextTick(() => this.updateMetrics());
            },
        },
    },

    mounted() {
        this.updateMetrics();

        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(() => this.updateMetrics());
        }
    },

    methods: {
        createdComponent() {
            this.initElementConfig('zen-marquee');
        },

        getIconSVG(icon) {
            return iconSVG(icon);
        },

        updateMetrics() {
            this.measureBand('front', this.config.speed.value);

            if (this.hasBackBand) {
                this.measureBand('back', this.config.backSpeed.value);
            }
        },

        measureBand(band, configuredSpeed) {
            const group = this.$refs[`${band}Group`];
            const element = Array.isArray(group) ? group[0] : group;

            if (!element) {
                return;
            }

            const groupWidth = element.getBoundingClientRect().width;

            if (!groupWidth) {
                return;
            }

            const speed = Math.max(1, parseInt(configuredSpeed, 10) || 30);

            this[`${band}Shift`] = Math.round(groupWidth);
            this[`${band}Duration`] = Math.round((groupWidth / speed) * 100) / 100;
        },
    },
});
