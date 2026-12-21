import template from './zen-hotspot-editor.html.twig';
import './zen-hotspot-editor.scss';

import { HOTSPOT_TYPES, clampPosition, createHotspot } from './hotspot';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

const { Component } = Shopware;
const { Criteria } = Shopware.Data;

/**
 * pointer movement in px, below it a pointerdown / pointerup on a spot counts as click and not as drag
 */
const DRAG_THRESHOLD = 3;

/**
 * Editor for hotspots on an image. Mutates the passed hotspots array directly and emits
 * `change` after every modification.
 */
Component.register('zen-hotspot-editor', {
    template,

    inject: ['repositoryFactory', 'feature'],

    emits: ['change', 'update:activeId', 'select-media'],

    props: {
        hotspots: {
            type: Array,
            required: true,
        },

        mediaUrl: {
            type: String,
            required: false,
            default: null,
        },

        // allowed hotspot types, the first one is used for new hotspots
        types: {
            type: Array,
            required: false,
            default() {
                return HOTSPOT_TYPES;
            },
        },

        disabled: {
            type: Boolean,
            required: false,
            default: false,
        },

        // 'stacked' = image above the list, 'side' = image next to the list (fullscreen)
        layout: {
            type: String,
            required: false,
            default: 'stacked',
        },

        allowFullscreen: {
            type: Boolean,
            required: false,
            default: true,
        },

        // optional, keeps the selection in sync between the inline and the fullscreen editor
        activeId: {
            type: String,
            required: false,
            default: undefined,
        },
    },

    data() {
        return {
            internalActiveId: null,
            dragState: null,
            lastDragEnd: 0,
            isFullscreen: false,

            // productId => product entity or null, if the product does not exist anymore
            products: {},
        };
    },

    computed: {
        currentActiveId: {
            get() {
                return this.activeId !== undefined ? this.activeId : this.internalActiveId;
            },

            set(value) {
                this.internalActiveId = value;
                this.$emit('update:activeId', value);
            },
        },

        typeOptions() {
            return this.types.map((type) => {
                return { value: type, label: this.$t(`sw-cms.components.zenHotspotEditor.type.${type}`) };
            });
        },

        productRepository() {
            return this.repositoryFactory.create('product');
        },

        productContext() {
            return { ...Shopware.Context.api, inheritance: true };
        },

        productCriteria() {
            const criteria = new Criteria(1, 25);
            criteria.addAssociation('options.group');

            return criteria;
        },

        // a string, so the watcher only fires when products were added or changed
        productIds() {
            return this.hotspots
                .filter(hotspot => hotspot.type === 'product' && hotspot.productId)
                .map(hotspot => hotspot.productId)
                .join(',');
        },
    },

    watch: {
        productIds: {
            handler() {
                this.loadProducts();
            },
            immediate: true,
        },
    },

    methods: {
        emitChange() {
            this.$emit('change');
        },

        isActive(hotspot) {
            return this.currentActiveId === hotspot.id;
        },

        selectHotspot(hotspot, scroll = true) {
            this.currentActiveId = hotspot ? hotspot.id : null;

            if (hotspot && scroll) {
                this.scrollItemIntoView(hotspot);
            }
        },

        onToggleItem(hotspot) {
            this.selectHotspot(this.isActive(hotspot) ? null : hotspot);
        },

        /**
         * Scrolls only the container of the list. scrollIntoView() would scroll the modal as well
         * and move the image out of view. In the stacked layout the image sticks to the top of the
         * modal, so the visible area of the list starts below it.
         */
        scrollItemIntoView(hotspot) {
            this.$nextTick(() => {
                const item = this.$refs.list?.querySelector(`[data-hotspot-id="${hotspot.id}"]`);
                const container = item && this.getScrollParent(item);

                if (!container) {
                    return;
                }

                const gap = 8;
                const containerRect = container.getBoundingClientRect();
                const stageBottom = this.layout === 'stacked' && this.$refs.stage
                    ? this.$refs.stage.getBoundingClientRect().bottom
                    : containerRect.top;
                const visibleTop = Math.max(containerRect.top, stageBottom);
                const itemRect = item.getBoundingClientRect();
                let offset = 0;

                if (itemRect.top < visibleTop) {
                    offset = itemRect.top - visibleTop - gap;
                } else if (itemRect.bottom > containerRect.bottom) {
                    // a long entry is aligned to its top, so the header stays visible
                    offset = Math.min(itemRect.bottom - containerRect.bottom + gap, itemRect.top - visibleTop - gap);
                }

                if (offset) {
                    container.scrollBy({ top: offset, behavior: 'smooth' });
                }
            });
        },

        getScrollParent(element) {
            let parent = element.parentElement;

            while (parent && parent !== document.body) {
                const { overflowY } = window.getComputedStyle(parent);

                if ((overflowY === 'auto' || overflowY === 'scroll') && parent.scrollHeight > parent.clientHeight) {
                    return parent;
                }

                parent = parent.parentElement;
            }

            return null;
        },

        // ---- list actions ----

        onAddHotspot(position = {}) {
            if (this.disabled) {
                return;
            }

            const hotspot = createHotspot({ type: this.types[0], ...position });

            this.hotspots.push(hotspot);
            this.selectHotspot(hotspot);
            this.emitChange();
        },

        onRemoveHotspot(index) {
            const removed = this.hotspots.splice(index, 1)[0];

            if (removed && this.isActive(removed)) {
                this.currentActiveId = null;
            }

            this.emitChange();
        },

        onMoveHotspot(index, offset) {
            const target = index + offset;

            if (target < 0 || target > this.hotspots.length - 1) {
                return;
            }

            const hotspot = this.hotspots.splice(index, 1)[0];
            this.hotspots.splice(target, 0, hotspot);

            this.emitChange();
        },

        // ---- image interaction ----

        getPositionFromEvent(event) {
            const rect = this.$refs.canvas.getBoundingClientRect();

            if (!rect.width || !rect.height) {
                return null;
            }

            return {
                left: clampPosition(((event.clientX - rect.left) / rect.width) * 100),
                top: clampPosition(((event.clientY - rect.top) / rect.height) * 100),
            };
        },

        onCanvasClick(event) {
            // clicks on a spot select it, they are handled by the pointer events of the spot
            if (this.disabled || event.target.closest('.zen-hotspot-editor__spot')) {
                return;
            }

            // some browsers dispatch the click after a drag to the image instead of the spot
            if (Date.now() - this.lastDragEnd < 300) {
                return;
            }

            const position = this.getPositionFromEvent(event);

            if (position) {
                this.onAddHotspot(position);
            }
        },

        onSpotPointerDown(hotspot, event) {
            if (event.pointerType === 'mouse' && event.button !== 0) {
                return;
            }

            // prevents the native image drag and text selection, the focus is set manually,
            // so the arrow keys work right after a click
            event.preventDefault();
            event.currentTarget.focus({ preventScroll: true });

            // the entry is scrolled into view on release, nothing moves while the spot is grabbed
            this.selectHotspot(hotspot, false);

            if (this.disabled) {
                this.scrollItemIntoView(hotspot);

                return;
            }

            event.currentTarget.setPointerCapture(event.pointerId);

            this.dragState = {
                hotspot,
                startX: event.clientX,
                startY: event.clientY,
                moved: false,
            };
        },

        onSpotPointerMove(event) {
            if (!this.dragState) {
                return;
            }

            const distance = Math.hypot(event.clientX - this.dragState.startX, event.clientY - this.dragState.startY);

            if (!this.dragState.moved && distance < DRAG_THRESHOLD) {
                return;
            }

            this.dragState.moved = true;

            const position = this.getPositionFromEvent(event);

            if (position) {
                this.dragState.hotspot.top = position.top;
                this.dragState.hotspot.left = position.left;
            }
        },

        onSpotPointerUp() {
            if (!this.dragState) {
                return;
            }

            const { moved, hotspot } = this.dragState;
            this.dragState = null;

            this.scrollItemIntoView(hotspot);

            if (moved) {
                this.lastDragEnd = Date.now();
                this.emitChange();
            }
        },

        onSpotKeyDown(hotspot, index, event) {
            const step = event.shiftKey ? 5 : 0.5;
            const moves = {
                ArrowUp: ['top', -step],
                ArrowDown: ['top', step],
                ArrowLeft: ['left', -step],
                ArrowRight: ['left', step],
            };

            if (event.key === 'Escape') {
                this.selectHotspot(null);

                return;
            }

            if (this.disabled) {
                return;
            }

            if (moves[event.key]) {
                event.preventDefault();

                const [property, offset] = moves[event.key];
                hotspot[property] = clampPosition(hotspot[property] + offset);

                this.selectHotspot(hotspot, false);
                this.emitChange();

                return;
            }

            if (event.key === 'Delete' || event.key === 'Backspace') {
                event.preventDefault();
                this.onRemoveHotspot(index);
            }
        },

        // ---- hotspot content ----

        onChangeType(hotspot, type) {
            hotspot.type = type;
            this.emitChange();
        },

        onChangeProduct(hotspot, productId, product) {
            hotspot.productId = productId || null;

            if (productId && product) {
                this.products = { ...this.products, [productId]: product };
            }

            this.emitChange();
        },

        onChangeContent(hotspot, content) {
            if (content === hotspot.content) {
                return;
            }

            hotspot.content = content;
            this.emitChange();
        },

        onChangeUrl(hotspot, url) {
            if (url === hotspot.url) {
                return;
            }

            hotspot.url = url;
            this.emitChange();
        },

        async loadProducts() {
            const ids = [...new Set(this.productIds.split(',').filter(id => id && !(id in this.products)))];

            if (!ids.length) {
                return;
            }

            const criteria = new Criteria(1, ids.length);
            criteria.setIds(ids);
            criteria.addAssociation('options.group');

            try {
                const result = await this.productRepository.search(criteria, this.productContext);
                const products = { ...this.products };

                // products, that are not found anymore are stored as null, so they can be marked
                ids.forEach((id) => {
                    products[id] = result.get(id) || null;
                });

                this.products = products;
            } catch {
                // the names are only used for the labels, the editor keeps working without them
            }
        },

        getProduct(hotspot) {
            return hotspot.productId ? this.products[hotspot.productId] : undefined;
        },

        getProductName(product) {
            return product?.translated?.name || product?.name || '';
        },

        /**
         * Products are only shown in the storefront, if they are available. Missing and inactive
         * products are marked in the editor, as their hotspot will not be visible.
         */
        hasWarning(hotspot) {
            if (hotspot.type !== 'product') {
                return false;
            }

            if (!hotspot.productId) {
                return true;
            }

            const product = this.getProduct(hotspot);

            return product === null || (product && product.active === false);
        },

        getWarningText(hotspot) {
            if (!hotspot.productId) {
                return this.$t('sw-cms.components.zenHotspotEditor.warning.noProduct');
            }

            return this.$t('sw-cms.components.zenHotspotEditor.warning.productUnavailable');
        },

        getSummary(hotspot) {
            if (hotspot.type === 'product') {
                return this.getProductName(this.getProduct(hotspot));
            }

            return hotspot.title || '';
        },

        getSpotLabel(hotspot, index) {
            const summary = this.getSummary(hotspot);
            const number = this.$t('sw-cms.components.zenHotspotEditor.spotLabel', { number: index + 1 });

            return summary ? `${number}: ${summary}` : number;
        },

        // ---- fullscreen ----

        openFullscreen() {
            this.isFullscreen = true;
        },

        closeFullscreen() {
            this.isFullscreen = false;

            const hotspot = this.hotspots.find(item => item.id === this.currentActiveId);

            if (hotspot) {
                this.scrollItemIntoView(hotspot);
            }
        },

        onSelectMedia() {
            this.$emit('select-media');
        },
    },
});
