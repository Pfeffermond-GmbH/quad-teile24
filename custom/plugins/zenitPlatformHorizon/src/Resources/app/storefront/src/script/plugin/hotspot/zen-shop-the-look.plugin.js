/**
 * Connects the hotspots of the image (ZenHotspot) with the product slider (ProductSlider) of shop the look.
 *
 * - a hotspot is opened: the slider moves to the product card, the other cards are dimmed
 * - a product card is hovered or focused: the label of its hotspot is opened and the hotspot is highlighted
 *
 * Both plugins are loaded asynchronously, so their instances are only read when they are needed and
 * the events of ZenHotspot are received as DOM events of its element.
 */
export default class ZenShopTheLookPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * ids of the products in the order of the slider items
         */
        productIds: [],

        hotspotSelector: '[data-zen-hotspot]',
        sliderSelector: '[data-product-slider]',
        sliderItemSelector: '.product-slider-item',

        /**
         * set on the element while a product is active, the other cards are dimmed
         */
        hasActiveClass: 'has-active-product',

        /**
         * set on the slider item of the active product
         */
        activeClass: 'is-active-product',
    };

    init() {
        this._hotspotEl = this.el.querySelector(this.options.hotspotSelector);
        this._sliderEl = this.el.querySelector(this.options.sliderSelector);

        if (!this._hotspotEl || !this._sliderEl || !this.options.productIds.length) return;

        this._hoveredItem = null;
        this._openedByCard = null;

        this._onHotspotOpen = this._onHotspotOpen.bind(this);
        this._onHotspotClose = this._onHotspotClose.bind(this);
        this._onItemEnter = this._onItemEnter.bind(this);
        this._onItemLeave = this._onItemLeave.bind(this);

        this._registerEvents();
    }

    _registerEvents() {
        this._hotspotEl.addEventListener('onOpen', this._onHotspotOpen);
        this._hotspotEl.addEventListener('onClose', this._onHotspotClose);

        // delegated, the slider may wrap or rebuild its items
        this._sliderEl.addEventListener('pointerover', this._onItemEnter);
        this._sliderEl.addEventListener('pointerout', this._onItemLeave);
        this._sliderEl.addEventListener('focusin', this._onItemEnter);
        this._sliderEl.addEventListener('focusout', this._onItemLeave);
    }

    // ---- hotspot -> slider ----

    _onHotspotOpen(event) {
        const index = this.options.productIds.indexOf(event.detail?.productId);

        if (index < 0) {
            this._setActiveItem(null);

            return;
        }

        this._setActiveItem(this._getItems()[index] || null);
        this._goTo(index);
    }

    _onHotspotClose() {
        this._setActiveItem(null);
    }

    _setActiveItem(activeItem) {
        this._getItems().forEach((item) => {
            item.classList.toggle(this.options.activeClass, item === activeItem);
        });

        this.el.classList.toggle(this.options.hasActiveClass, !!activeItem);
    }

    /**
     * moves the slider only, if the card is not visible already. The slider moves horizontally,
     * the page itself is not scrolled.
     */
    _goTo(index) {
        const slider = this._getSlider();

        if (!slider) return;

        const info = slider.getInfo();
        const firstVisible = info.index;
        const lastVisible = info.index + info.items - 1;

        if (index < firstVisible || index > lastVisible) {
            slider.goTo(Math.min(index, Math.max(0, info.slideCount - info.items)));
        }
    }

    _getSlider() {
        const plugin = window.PluginManager.getPluginInstanceFromElement(this._sliderEl, 'ProductSlider');

        return plugin && plugin._slider ? plugin._slider : null;
    }

    _getItems() {
        return Array.from(this._sliderEl.querySelectorAll(this.options.sliderItemSelector))
            .filter(item => !item.classList.contains('tns-slide-cloned'));
    }

    // ---- slider -> hotspot ----

    _onItemEnter(event) {
        if (event.type === 'pointerover' && event.pointerType !== 'mouse') return;

        const item = event.target.closest(this.options.sliderItemSelector);

        if (!item || item === this._hoveredItem) return;

        this._hoveredItem = item;
        this._showProduct(this.options.productIds[this._getItems().indexOf(item)] || null);
    }

    _onItemLeave(event) {
        if (event.type === 'pointerout' && event.pointerType !== 'mouse') return;

        // the pointer or the focus moves within the same card
        if (this._hoveredItem && event.relatedTarget && this._hoveredItem.contains(event.relatedTarget)) return;

        this._hoveredItem = null;
        this._showProduct(null);
    }

    /**
     * Opens the label of the product's hotspot and highlights it, null closes it again. A hotspot the
     * customer opened by click stays open, only the one opened by a card is closed.
     */
    _showProduct(productId) {
        const hotspotPlugin = window.PluginManager.getPluginInstanceFromElement(this._hotspotEl, 'ZenHotspot');

        if (!hotspotPlugin || typeof hotspotPlugin.highlight !== 'function') return;

        hotspotPlugin.highlight(productId);

        if (productId) {
            const openId = hotspotPlugin.getOpenId();

            hotspotPlugin.openProduct(productId, false);

            // only a hotspot opened by the card is closed again, when the card is left
            this._openedByCard = hotspotPlugin.getOpenId() !== openId ? hotspotPlugin.getOpenId() : null;

            return;
        }

        if (this._openedByCard && hotspotPlugin.getOpenId() === this._openedByCard) {
            hotspotPlugin.close();
        }

        this._openedByCard = null;
    }
}
