import template from './sw-cms-el-zen-accordion.html.twig';
import './sw-cms-el-zen-accordion.scss';

import { iconSVG } from '../../zen-features/icon';

const { Component, Mixin } = Shopware;

Component.register('sw-cms-el-zen-accordion', {
    template,

    emits: ['element-update'],

    mixins: [
        Mixin.getByName('cms-element'),
    ],

    data() {
        return {
            // preview state only, it is not saved - holds the entries whose open state
            // differs from their initial state
            toggledItems: [],
        };
    },

    computed: {
        items() {
            const items = this.element?.config?.accordionItems?.value;

            return Array.isArray(items) ? items : [];
        },

        elemClasses() {
            const config = this.element.config;

            return [
                `is--${config.style.value || 'filled'}`,
                config.customTypography.value ? `zen-font-family-${config.fontFamily.value || 'base'}` : null,
            ];
        },

        elemStyles() {
            const config = this.element.config;
            const styles = {
                '--zen-cms-accordion-icon-size': config.iconSize.value,
            };

            // every group is only applied, if its switch deviates from the theme defaults
            if (config.customColors.value) {
                Object.assign(styles, {
                    '--zen-cms-accordion-title-color': config.titleColor.value,
                    '--zen-cms-accordion-title-bg': config.titleBackgroundColor.value,
                    '--zen-cms-accordion-title-active-color': config.titleActiveColor.value,
                    '--zen-cms-accordion-title-active-bg': config.titleActiveBackgroundColor.value,
                    '--zen-cms-accordion-content-color': config.contentColor.value,
                    '--zen-cms-accordion-content-bg': config.contentBackgroundColor.value,
                    '--zen-cms-accordion-border-color': config.borderColor.value,
                    '--zen-cms-accordion-icon-color': config.iconColor.value,
                });
            }

            if (config.customSpacing.value) {
                Object.assign(styles, {
                    '--zen-cms-accordion-radius': config.borderRadius.value,
                    '--zen-cms-accordion-spacing': config.itemSpacing.value,
                });
            }

            if (config.customTypography.value) {
                Object.assign(styles, {
                    '--zen-cms-accordion-font-size': config.fontSize.value,
                    '--zen-cms-accordion-font-weight': config.fontWeight.value,
                    '--zen-cms-accordion-text-transform': config.textTransform.value,
                });
            }

            // empty values fall back to the defaults of the stylesheet
            return Object.fromEntries(Object.entries(styles).filter(([, value]) => !!value));
        },

        alignStyles() {
            return {
                'align-self': this.element.config.verticalAlign.value || null,
            };
        },
    },

    created() {
        this.createdComponent();
    },

    methods: {
        createdComponent() {
            this.initElementConfig('zen-accordion');
        },

        // like in the storefront, single mode only opens the first entry marked as expanded
        isInitiallyOpen(accordionItem) {
            if (this.element.config.displayMode.value === 'single') {
                return this.items.find(item => item.expanded) === accordionItem;
            }

            return !!accordionItem.expanded;
        },

        isItemOpen(accordionItem) {
            return this.isInitiallyOpen(accordionItem) !== this.toggledItems.includes(accordionItem);
        },

        onToggleItem(accordionItem) {
            const open = !this.isItemOpen(accordionItem);

            // like in the storefront, single mode closes all other entries
            if (open && this.element.config.displayMode.value === 'single') {
                this.toggledItems = this.items.filter(item => this.isInitiallyOpen(item) !== (item === accordionItem));

                return;
            }

            this.toggledItems = this.toggledItems.includes(accordionItem)
                ? this.toggledItems.filter(item => item !== accordionItem)
                : [...this.toggledItems, accordionItem];
        },

        getIconSVG(icon) {
            return iconSVG(icon);
        },
    },
});
