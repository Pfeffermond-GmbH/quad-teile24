import template from './sw-cms-el-config-zen-testimonial.html.twig';
import './sw-cms-el-config-zen-testimonial.scss';

const { Component, Mixin } = Shopware;

Component.register('sw-cms-el-config-zen-testimonial', {
    template,

    inject: ['repositoryFactory', 'feature'],

    emits: ['element-update'],

    mixins: [
        Mixin.getByName('cms-element'),
    ],

    data() {
        return {
            activeTabItem: null,
            mediaModalIsOpen: false,
            currentIndex: null,

            // ui state only, it is not saved - holds the entries themselves instead of their
            // index, so an entry stays open while it is moved up or down
            openItems: [],
        };
    },

    computed: {
        tabItems() {
            return [
                { label: this.$t('sw-cms.elements.zenTestimonial.config.tab.content'), name: 'content' },
                { label: this.$t('sw-cms.elements.zenTestimonial.config.tab.settings'), name: 'settings' },
            ];
        },

        defaultTabItem() {
            return this.tabItems[0].name;
        },

        mediaRepository() {
            return this.repositoryFactory.create('media');
        },

        items() {
            const items = this.element.config?.testimonialItems?.value;

            return Array.isArray(items) ? items : [];
        },

        fontFamilyOptions() {
            return [
                { value: 'base', label: this.$t('sw-cms.elements.zenTestimonial.config.settings.options.fontFamilyBase') },
                { value: 'headline', label: this.$t('sw-cms.elements.zenTestimonial.config.settings.options.fontFamilyHeadline') },
            ];
        },

        fontWeightOptions() {
            return [
                { value: '100', label: this.$t('sw-cms.elements.zenTestimonial.config.settings.options.fw100') },
                { value: '200', label: this.$t('sw-cms.elements.zenTestimonial.config.settings.options.fw200') },
                { value: '300', label: this.$t('sw-cms.elements.zenTestimonial.config.settings.options.fw300') },
                { value: '400', label: this.$t('sw-cms.elements.zenTestimonial.config.settings.options.fw400') },
                { value: '500', label: this.$t('sw-cms.elements.zenTestimonial.config.settings.options.fw500') },
                { value: '600', label: this.$t('sw-cms.elements.zenTestimonial.config.settings.options.fw600') },
                { value: '700', label: this.$t('sw-cms.elements.zenTestimonial.config.settings.options.fw700') },
                { value: '800', label: this.$t('sw-cms.elements.zenTestimonial.config.settings.options.fw800') },
                { value: '900', label: this.$t('sw-cms.elements.zenTestimonial.config.settings.options.fw900') },
            ];
        },

        avatarPositionOptions() {
            return [
                { value: 'left', label: this.$t('sw-cms.elements.zenTestimonial.config.settings.options.avatarLeft') },
                { value: 'top', label: this.$t('sw-cms.elements.zenTestimonial.config.settings.options.avatarTop') },
            ];
        },

        textAlignOptions() {
            return [
                { value: 'left', label: this.$t('sw-cms.elements.zenTestimonial.config.settings.options.alignLeft') },
                { value: 'center', label: this.$t('sw-cms.elements.zenTestimonial.config.settings.options.alignCenter') },
                { value: 'right', label: this.$t('sw-cms.elements.zenTestimonial.config.settings.options.alignRight') },
            ];
        },

        navigationArrowOptions() {
            return [
                { value: 'none', label: this.$t('sw-cms.elements.imageSlider.config.label.navigationPositionNone') },
                { value: 'inside', label: this.$t('sw-cms.elements.imageSlider.config.label.navigationPositionInside') },
                { value: 'outside', label: this.$t('sw-cms.elements.imageSlider.config.label.navigationPositionOutside') },
            ];
        },

        titleTagOptions() {
            return ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div'].map((tag) => {
                return { value: tag, label: tag };
            });
        },

        verticalAlignOptions() {
            return [
                { value: 'flex-start', label: this.$t('sw-cms.elements.general.config.label.verticalAlignTop') },
                { value: 'center', label: this.$t('sw-cms.elements.general.config.label.verticalAlignCenter') },
                { value: 'flex-end', label: this.$t('sw-cms.elements.general.config.label.verticalAlignBottom') },
            ];
        },
    },

    created() {
        this.createdComponent();
    },

    mounted() {
        this.activeTabItem = this.tabItems[0].name;
    },

    methods: {
        createdComponent() {
            this.initElementConfig('zen-testimonial');

            // the item list is the only array based config value and must never be undefined
            if (!Array.isArray(this.element.config.testimonialItems.value)) {
                this.element.config.testimonialItems.value = [];
            }
        },

        setActiveTabItem(item) {
            this.$emit('new-item-active', item);
            this.activeTabItem = item;
        },

        emitUpdateEl() {
            this.$emit('element-update', this.element);
        },

        uploadTag(index) {
            return `cms-element-zen-testimonial-${this.element.id}-${index}`;
        },

        onAddItem() {
            this.items.push({
                mediaId: null,
                mediaUrl: null,
                rating: 5,
                quote: '',
                name: '',
                subline: '',
                url: null,
                newTab: false,
            });

            // a new entry is opened right away, as it has to be filled in
            this.openItems.push(this.items[this.items.length - 1]);

            this.$emit('element-update', this.element);
        },

        onRemoveItem(index) {
            const removed = this.items.splice(index, 1)[0];

            this.openItems = this.openItems.filter(item => item !== removed);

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

        onChangeQuote(testimonialItem, quote) {
            if (quote === testimonialItem.quote) {
                return;
            }

            testimonialItem.quote = quote;

            this.$emit('element-update', this.element);
        },

        onToggleAll(open) {
            this.openItems = open ? [...this.items] : [];
        },

        isItemOpen(testimonialItem) {
            return this.openItems.includes(testimonialItem);
        },

        onToggleItem(testimonialItem) {
            if (this.isItemOpen(testimonialItem)) {
                this.openItems = this.openItems.filter(item => item !== testimonialItem);

                return;
            }

            this.openItems.push(testimonialItem);
        },

        starFillStyle(rating, position) {
            const fill = Math.min(Math.max((parseFloat(rating) || 0) - (position - 1), 0), 1);

            // quarter steps like the storefront rating
            return { clipPath: `inset(0 ${(1 - Math.round(fill * 4) / 4) * 100}% 0 0)` };
        },

        async onImageUpload({ targetId }, index) {
            const media = await this.mediaRepository.get(targetId);

            this.setMedia(index, media);
        },

        onImageRemove(index) {
            this.items[index].mediaId = null;
            this.items[index].mediaUrl = null;

            this.$emit('element-update', this.element);
        },

        onOpenMediaModal(index) {
            this.currentIndex = index;
            this.mediaModalIsOpen = true;
        },

        onCloseMediaModal() {
            this.mediaModalIsOpen = false;
            this.currentIndex = null;
        },

        onSelectionChanges(mediaItems) {
            if (!mediaItems || !mediaItems.length || this.currentIndex === null) {
                return;
            }

            this.setMedia(this.currentIndex, mediaItems[0]);
        },

        setMedia(index, media) {
            if (!media || !this.items[index]) {
                return;
            }

            this.items[index].mediaId = media.id;
            this.items[index].mediaUrl = media.url;

            this.$emit('element-update', this.element);
        },
    },
});
