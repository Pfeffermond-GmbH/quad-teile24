import template from './sw-cms-el-zen-brand.html.twig';
import './sw-cms-el-zen-brand.scss';

const { Component, Mixin } = Shopware;
const { Criteria } = Shopware.Data;

Component.register('sw-cms-el-zen-brand', {
    template,

    inject: ['repositoryFactory'],

    emits: ['element-update'],

    mixins: [
        Mixin.getByName('cms-element'),
    ],

    data() {
        return {
            manufacturers: [],
        };
    },

    computed: {
        manufacturerRepository() {
            return this.repositoryFactory.create('product_manufacturer');
        },

        // the editor stage is roughly as wide as the xl viewport
        visibleCount() {
            return Math.max(1, Math.round(parseFloat(this.element.config.itemsXL.value) || 6));
        },

        visibleManufacturers() {
            return this.manufacturers.slice(0, this.visibleCount);
        },

        placeholderCount() {
            return this.manufacturers.length > 0 ? 0 : this.visibleCount;
        },

        hasNavigation() {
            return this.element.config.navigationArrows.value !== 'none';
        },

        elemStyles() {
            const config = this.element.config;
            const styles = {
                '--zen-cms-brand-items': this.visibleCount,
                '--zen-cms-brand-gutter': config.gutter.value || '16px',
                '--zen-cms-brand-logo-height': config.logoHeight.value || '60px',
            };

            if (config.customTile.value) {
                Object.assign(styles, {
                    '--zen-cms-brand-tile-bg': config.tileBackgroundColor.value,
                    '--zen-cms-brand-tile-border-color': config.tileBorderColor.value,
                    '--zen-cms-brand-tile-border-width': config.tileBorderWidth.value,
                    '--zen-cms-brand-tile-radius': config.tileBorderRadius.value,
                    '--zen-cms-brand-tile-padding': config.tilePadding.value,
                });
            }

            return Object.fromEntries(Object.entries(styles).filter(([, value]) => !!value));
        },

        reloadKey() {
            const config = this.element.config;

            return JSON.stringify([
                config.selectionMode.value,
                config.manufacturers.value,
                config.onlyWithLogo.value,
                config.limit.value,
            ]);
        },
    },

    watch: {
        reloadKey() {
            this.loadManufacturers();
        },

        'element.config.selectionMode.value'() {
            this.updateRequiredManufacturers();
        },
    },

    created() {
        this.createdComponent();
    },

    methods: {
        createdComponent() {
            this.initElementConfig('zen-brand');
            this.updateRequiredManufacturers();
            this.loadManufacturers();
        },

        // the required flag is removed before saving, so it is set again whenever the element is
        // rendered - the cms page then refuses to save a manual slider without manufacturers
        updateRequiredManufacturers() {
            const manufacturers = this.element?.config?.manufacturers;

            if (manufacturers) {
                manufacturers.required = this.element.config.selectionMode.value !== 'all';
            }
        },

        async loadManufacturers() {
            const config = this.element.config;
            const isManual = config.selectionMode.value !== 'all';
            const ids = Array.isArray(config.manufacturers.value) ? config.manufacturers.value : [];

            if (isManual && ids.length === 0) {
                this.manufacturers = [];

                return;
            }

            const criteria = new Criteria(1, isManual ? ids.length : this.visibleCount);
            criteria.addAssociation('media');

            if (isManual) {
                criteria.setIds(ids);
            } else {
                criteria.addSorting(Criteria.sort('name', 'ASC'));
            }

            if (config.onlyWithLogo.value) {
                criteria.addFilter(Criteria.not('AND', [Criteria.equals('mediaId', null)]));
            }

            const result = await this.manufacturerRepository.search(criteria);

            this.manufacturers = isManual
                ? ids.map(id => result.get(id)).filter(manufacturer => !!manufacturer)
                : Array.from(result);
        },
    },
});
