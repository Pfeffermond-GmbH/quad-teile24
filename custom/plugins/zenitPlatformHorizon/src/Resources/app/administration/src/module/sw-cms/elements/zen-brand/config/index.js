import template from './sw-cms-el-config-zen-brand.html.twig';
import './sw-cms-el-config-zen-brand.scss';

const { Component, Mixin } = Shopware;
const { Criteria } = Shopware.Data;

Component.register('sw-cms-el-config-zen-brand', {
    template,

    inject: ['repositoryFactory'],

    emits: ['element-update'],

    mixins: [
        Mixin.getByName('cms-element'),
    ],

    data() {
        return {
            activeTabItem: null,
            manufacturerEntities: {},
        };
    },

    computed: {
        tabItems() {
            return [
                { label: this.$t('sw-cms.elements.zenBrand.config.tab.content'), name: 'content' },
                { label: this.$t('sw-cms.elements.zenBrand.config.tab.settings'), name: 'settings' },
            ];
        },

        defaultTabItem() {
            return this.tabItems[0].name;
        },

        manufacturerRepository() {
            return this.repositoryFactory.create('product_manufacturer');
        },

        manufacturerIds() {
            const ids = this.element?.config?.manufacturers?.value;

            return Array.isArray(ids) ? ids : [];
        },

        // the order of the ids is the order of the slider
        selectedManufacturers() {
            return this.manufacturerIds.map((id) => {
                return this.manufacturerEntities[id] || { id, translated: {} };
            });
        },

        titleTagOptions() {
            return ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div'].map((tag) => {
                return { value: tag, label: tag };
            });
        },

        selectionModeOptions() {
            return [
                { value: 'manual', label: this.$t('sw-cms.elements.zenBrand.config.content.options.selectionManual') },
                { value: 'all', label: this.$t('sw-cms.elements.zenBrand.config.content.options.selectionAll') },
            ];
        },

        navigationArrowsOptions() {
            return [
                { value: 'none', label: this.$t('sw-cms.elements.zenBrand.config.settings.options.navigationNone') },
                { value: 'inside', label: this.$t('sw-cms.elements.zenBrand.config.settings.options.navigationInside') },
                { value: 'outside', label: this.$t('sw-cms.elements.zenBrand.config.settings.options.navigationOutside') },
            ];
        },

        linkTypeOptions() {
            return [
                { value: 'none', label: this.$t('sw-cms.elements.zenBrand.config.settings.options.linkNone') },
                { value: 'url', label: this.$t('sw-cms.elements.zenBrand.config.settings.options.linkUrl') },
            ];
        },

        verticalAlignOptions() {
            return [
                { value: 'flex-start', label: this.$t('sw-cms.elements.general.config.label.verticalAlignTop') },
                { value: 'center', label: this.$t('sw-cms.elements.general.config.label.verticalAlignCenter') },
                { value: 'flex-end', label: this.$t('sw-cms.elements.general.config.label.verticalAlignBottom') },
            ];
        },
    },

    watch: {
        manufacturerIds: {
            handler() {
                this.loadManufacturers();
            },
            immediate: true,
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
            this.initElementConfig('zen-brand');

            // the manufacturer list is the only array based config value and must never be undefined
            if (!Array.isArray(this.element.config.manufacturers.value)) {
                this.element.config.manufacturers.value = [];
            }

            this.updateRequiredManufacturers();
        },

        // only the manual selection needs manufacturers, the cms page then refuses to save without them
        updateRequiredManufacturers() {
            this.element.config.manufacturers.required = this.element.config.selectionMode.value !== 'all';
        },

        onChangeSelectionMode() {
            this.updateRequiredManufacturers();

            this.$emit('element-update', this.element);
        },

        setActiveTabItem(item) {
            this.$emit('new-item-active', item);
            this.activeTabItem = item;
        },

        // loads name and logo of the selected manufacturers for the sortable list
        async loadManufacturers() {
            const missingIds = this.manufacturerIds.filter(id => !this.manufacturerEntities[id]);

            if (missingIds.length === 0) {
                return;
            }

            const criteria = new Criteria(1, missingIds.length);
            criteria.setIds(missingIds);
            criteria.addAssociation('media');

            const result = await this.manufacturerRepository.search(criteria);
            const entities = { ...this.manufacturerEntities };

            result.forEach((manufacturer) => {
                entities[manufacturer.id] = manufacturer;
            });

            this.manufacturerEntities = entities;
        },

        // the select returns its ids in its own order, so the existing order is kept and
        // newly selected manufacturers are appended at the end
        onChangeSelection(ids) {
            const newIds = Array.isArray(ids) ? ids : [];
            const kept = this.manufacturerIds.filter(id => newIds.includes(id));
            const added = newIds.filter(id => !kept.includes(id));

            this.element.config.manufacturers.value = [...kept, ...added];

            this.$emit('element-update', this.element);
        },

        onRemoveItem(index) {
            const ids = [...this.manufacturerIds];
            ids.splice(index, 1);

            this.element.config.manufacturers.value = ids;

            this.$emit('element-update', this.element);
        },

        onMoveItem(index, offset) {
            const target = index + offset;

            if (target < 0 || target > this.manufacturerIds.length - 1) {
                return;
            }

            const ids = [...this.manufacturerIds];
            const id = ids.splice(index, 1)[0];
            ids.splice(target, 0, id);

            this.element.config.manufacturers.value = ids;

            this.$emit('element-update', this.element);
        },

        onChangeSwitch() {
            this.$emit('element-update', this.element);
        },
    },
});
