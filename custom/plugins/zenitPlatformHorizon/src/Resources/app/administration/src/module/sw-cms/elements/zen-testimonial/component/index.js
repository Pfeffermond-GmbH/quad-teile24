import template from './sw-cms-el-zen-testimonial.html.twig';
import './sw-cms-el-zen-testimonial.scss';

const { Component, Mixin } = Shopware;

Component.register('sw-cms-el-zen-testimonial', {
    template,

    mixins: [
        Mixin.getByName('cms-element'),
    ],

    computed: {
        config() {
            return this.element.config;
        },

        items() {
            if (!Array.isArray(this.config.testimonialItems.value)) {
                return [];
            }

            return this.config.testimonialItems.value.filter((item) => item && item.quote);
        },

        columns() {
            return Math.max(1, parseInt(this.config.itemsXXL.value, 10) || 1);
        },

        showAvatar() {
            return this.config.showAvatar?.value !== false;
        },

        visibleItems() {
            return this.items.slice(0, this.columns);
        },

        elemClasses() {
            return [
                `is--avatar-${this.config.avatarPosition.value}`,
                `is--align-${this.config.textAlign.value}`,
                this.config.customClasses.value,
            ].filter((cssClass) => !!cssClass);
        },

        elemStyles() {
            const styles = {
                '--zen-cms-testimonial-color': this.config.textColor.value,
                '--zen-cms-testimonial-font-size': this.config.fontSize.value,
                '--zen-cms-testimonial-font-weight': this.config.fontWeight.value,
                '--zen-cms-testimonial-columns': this.columns,
                '--zen-cms-testimonial-gutter': this.config.gutter.value || '40px',
                '--zen-cms-testimonial-avatar-size': this.config.avatarSize.value || '110px',
                '--zen-cms-testimonial-avatar-radius': this.config.avatarBorderRadius.value || '50%',
            };

            if (this.config.customColors.value) {
                styles['--zen-cms-testimonial-card-background'] = this.config.cardBackground.value;
            }

            if (this.config.customSpacing.value) {
                styles['--zen-cms-testimonial-card-padding'] = this.config.cardPadding.value;
                styles['--zen-cms-testimonial-card-radius'] = this.config.cardBorderRadius.value;
            }

            return Object.fromEntries(Object.entries(styles).filter(([, value]) => !!value));
        },
    },

    created() {
        this.createdComponent();
    },

    methods: {
        // first letters of the first and last name part
        initials(item) {
            const parts = (item.name || '').trim().split(/\s+/).filter(Boolean);

            return parts.length ? (parts[0][0] + (parts.length > 1 ? parts[parts.length - 1][0] : '')).toUpperCase() : '';
        },

        createdComponent() {
            this.initElementConfig('zen-testimonial');
        },

        starFillStyle(rating, position) {
            const fill = Math.min(Math.max((parseFloat(rating) || 0) - (position - 1), 0), 1);

            // quarter steps like the storefront rating
            return { clipPath: `inset(0 ${(1 - Math.round(fill * 4) / 4) * 100}% 0 0)` };
        },
    },
});
