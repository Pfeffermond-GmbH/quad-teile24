import { createPopper } from '@popperjs/core';
import Debouncer from 'src/helper/debouncer.helper';

/**
 * Hotspots on an image (zen-hotspot-image, shop the look).
 *
 * - opens the popover of a hotspot on mouse hover, on tap / click and via keyboard
 * - places the popover next to the spot, so it stays inside the viewport
 * - in cover mode the spots are moved to the visible part of the cropped image,
 *   spots in the cropped area are hidden
 *
 * Other plugins can use open(id) / openProduct(productId) / close() / highlight(productId) and listen to the events `onOpen`
 * and `onClose`, e.g. to sync the hotspots with a product slider (see zen-shop-the-look.plugin.js).
 */
export default class ZenHotspotPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * 'standard', 'stretch' or 'cover'
         */
        displayMode: 'standard',

        /**
         * object-position of the image in cover mode
         */
        horizontalAlign: 'center',
        verticalAlign: 'center',

        hotspotSelector: '[data-zen-hotspot-item]',
        triggerSelector: '.zen-hotspot-trigger',
        popoverSelector: '.zen-hotspot-popover',
        imageSelector: '.zen-hotspot-image',

        openClass: 'is-open',
        outsideClass: 'is-outside',

        /**
         * set by highlight(): on the element, if a product is highlighted and on its hotspots
         */
        hasHighlightClass: 'has-highlight',
        highlightClass: 'is-highlighted',

        /**
         * popovers are placed right of the spot, otherwise left, below or above it
         */
        popoverPlacement: 'right',
        popoverFallbackPlacements: ['left', 'bottom', 'top'],

        /**
         * delay in ms before a popover opened by hover closes, so the mouse can reach the popover
         */
        hoverCloseDelay: 200,

        /**
         * distance in px between spot and popover
         */
        popoverOffset: 12,

        /**
         * minimum distance in px between popover and viewport edge
         */
        viewportPadding: 12,

        resizeDebounceTime: 100,
    };

    static OBJECT_POSITION = {
        left: 0,
        top: 0,
        center: 0.5,
        right: 1,
        bottom: 1,
    };

    init() {
        this._hotspots = Array.from(this.el.querySelectorAll(this.options.hotspotSelector));

        if (!this._hotspots.length) return;

        this._image = this.el.querySelector(this.options.imageSelector);
        this._activeHotspot = null;
        this._isPinned = false;
        this._closeTimeout = null;
        this._popper = null;

        // the original positions in percent of the image, in cover mode the inline styles are replaced
        this._positions = new Map(this._hotspots.map((hotspot) => {
            return [hotspot, {
                top: parseFloat(hotspot.style.top) || 0,
                left: parseFloat(hotspot.style.left) || 0,
            }];
        }));

        this._onTriggerClick = this._onTriggerClick.bind(this);
        this._onPointerEnter = this._onPointerEnter.bind(this);
        this._onPointerLeave = this._onPointerLeave.bind(this);
        this._onKeyDown = this._onKeyDown.bind(this);
        this._onFocusOut = this._onFocusOut.bind(this);
        this._onDocumentClick = this._onDocumentClick.bind(this);
        this._onResize = this._onResize.bind(this);
        this._debouncedOnResize = Debouncer.debounce(this._onResize, this.options.resizeDebounceTime);

        this._registerEvents();
        this._updateLayout();
    }

    /**
     * opens the hotspot with the given id (the id of the hotspot config, not the dom id)
     */
    open(id, pinned = true) {
        const hotspot = this._hotspots.find(item => item.dataset.zenHotspotItem === id);

        if (hotspot) {
            this._open(hotspot, pinned);
        }
    }

    /**
     * opens the first hotspot of a product, e.g. while its product card is hovered
     */
    openProduct(productId, pinned = false) {
        const hotspot = this._hotspots.find(item => item.dataset.zenHotspotProductId === productId);

        // an open hotspot keeps its state, e.g. stays pinned after a click
        if (hotspot && hotspot !== this._activeHotspot) {
            this._open(hotspot, pinned);
        }
    }

    close() {
        this._close();
    }

    /**
     * the id of the open hotspot (the id of the hotspot config) or null
     */
    getOpenId() {
        return this._activeHotspot ? this._activeHotspot.dataset.zenHotspotItem : null;
    }

    /**
     * highlights the hotspots of a product without opening them, e.g. while its product card is hovered,
     * null removes the highlight
     */
    highlight(productId = null) {
        let hasHighlight = false;

        this._hotspots.forEach((hotspot) => {
            const isHighlighted = !!productId && hotspot.dataset.zenHotspotProductId === productId;

            hotspot.classList.toggle(this.options.highlightClass, isHighlighted);
            hasHighlight = hasHighlight || isHighlighted;
        });

        this.el.classList.toggle(this.options.hasHighlightClass, hasHighlight);
    }

    _registerEvents() {
        this._hotspots.forEach((hotspot) => {
            const trigger = hotspot.querySelector(this.options.triggerSelector);

            // a hotspot without popover is a plain link
            if (!trigger || !hotspot.querySelector(this.options.popoverSelector)) return;

            trigger.addEventListener('click', this._onTriggerClick);
            hotspot.addEventListener('pointerenter', this._onPointerEnter);
            hotspot.addEventListener('pointerleave', this._onPointerLeave);
            hotspot.addEventListener('focusout', this._onFocusOut);
        });

        this.el.addEventListener('keydown', this._onKeyDown);
        document.addEventListener('click', this._onDocumentClick);

        window.addEventListener('resize', this._debouncedOnResize);

        if (this._image && !this._image.complete) {
            this._image.addEventListener('load', this._onResize, { once: true });
        }
    }

    _onResize() {
        this._updateLayout();

        this._popper?.update();
    }

    // ---- open / close ----

    _onTriggerClick(event) {
        const hotspot = event.currentTarget.closest(this.options.hotspotSelector);

        // a popover opened by hover stays open on click, it is only pinned
        if (this._activeHotspot === hotspot && this._isPinned) {
            this._close();

            return;
        }

        this._open(hotspot, true);
    }

    _onPointerEnter(event) {
        if (event.pointerType !== 'mouse') return;

        const hotspot = event.currentTarget;

        clearTimeout(this._closeTimeout);

        if (this._activeHotspot !== hotspot) {
            this._open(hotspot, false);
        }
    }

    _onPointerLeave(event) {
        if (event.pointerType !== 'mouse' || this._isPinned) return;

        const hotspot = event.currentTarget;

        clearTimeout(this._closeTimeout);
        this._closeTimeout = setTimeout(() => {
            if (this._activeHotspot === hotspot && !this._isPinned) {
                this._close();
            }
        }, this.options.hoverCloseDelay);
    }

    _onFocusOut(event) {
        const hotspot = event.currentTarget;

        // the focus moves into the popover, e.g. to its link
        if (event.relatedTarget && hotspot.contains(event.relatedTarget)) return;

        if (this._activeHotspot === hotspot && !hotspot.matches(':hover')) {
            this._close();
        }
    }

    _onKeyDown(event) {
        if (event.key !== 'Escape' || !this._activeHotspot) return;

        const trigger = this._activeHotspot.querySelector(this.options.triggerSelector);

        this._close();
        trigger?.focus();
    }

    _onDocumentClick(event) {
        if (this._activeHotspot && !this._activeHotspot.contains(event.target)) {
            this._close();
        }
    }

    _open(hotspot, pinned) {
        clearTimeout(this._closeTimeout);

        if (this._activeHotspot && this._activeHotspot !== hotspot) {
            this._close();
        }

        this._activeHotspot = hotspot;
        this._isPinned = pinned;

        hotspot.classList.add(this.options.openClass);
        hotspot.querySelector(this.options.triggerSelector)?.setAttribute('aria-expanded', 'true');

        this._createPopper(hotspot);

        this.$emitter.publish('onOpen', {
            id: hotspot.dataset.zenHotspotItem,
            productId: hotspot.dataset.zenHotspotProductId || null,
            pinned,
        });
    }

    _close() {
        clearTimeout(this._closeTimeout);

        const hotspot = this._activeHotspot;

        if (!hotspot) return;

        this._activeHotspot = null;
        this._isPinned = false;

        this._destroyPopper();

        hotspot.classList.remove(this.options.openClass);
        hotspot.querySelector(this.options.triggerSelector)?.setAttribute('aria-expanded', 'false');

        this.$emitter.publish('onClose', {
            id: hotspot.dataset.zenHotspotItem,
            productId: hotspot.dataset.zenHotspotProductId || null,
        });
    }

    // ---- popover placement ----

    _createPopper(hotspot) {
        const popover = hotspot.querySelector(this.options.popoverSelector);
        const trigger = hotspot.querySelector(this.options.triggerSelector);

        if (!popover || !trigger) return;

        this._destroyPopper();

        this._popper = createPopper(trigger, popover, {
            placement: this.options.popoverPlacement,
            modifiers: [
                { name: 'computeStyles', options: { gpuAcceleration: false } },
                { name: 'offset', options: { offset: [0, this.options.popoverOffset] } },
                { name: 'flip', options: { fallbackPlacements: this.options.popoverFallbackPlacements } },
                { name: 'preventOverflow', options: { padding: this.options.viewportPadding, altAxis: true } },
            ],
        });
    }

    _destroyPopper() {
        this._popper?.destroy();
        this._popper = null;
    }

    // ---- cover mode ----

    _updateLayout() {
        if (this.options.displayMode !== 'cover') return;

        const rect = this._getCoverRect();

        if (!rect) return;

        const width = this.el.clientWidth;
        const height = this.el.clientHeight;

        this._hotspots.forEach((hotspot) => {
            const position = this._positions.get(hotspot);
            const x = rect.left + rect.width * position.left / 100;
            const y = rect.top + rect.height * position.top / 100;
            const isOutside = x < 0 || y < 0 || x > width || y > height;

            hotspot.style.left = `${x / width * 100}%`;
            hotspot.style.top = `${y / height * 100}%`;
            hotspot.classList.toggle(this.options.outsideClass, isOutside);

            if (isOutside && this._activeHotspot === hotspot) {
                this._close();
            }
        });
    }

    /**
     * area of the image rendered with object-fit: cover, relative to the element
     */
    _getCoverRect() {
        const [imageWidth, imageHeight] = this._getImageSize();
        const width = this.el.clientWidth;
        const height = this.el.clientHeight;

        if (!imageWidth || !imageHeight || !width || !height) return null;

        const scale = Math.max(width / imageWidth, height / imageHeight);
        const renderedWidth = imageWidth * scale;
        const renderedHeight = imageHeight * scale;
        const positionX = ZenHotspotPlugin.OBJECT_POSITION[this.options.horizontalAlign] ?? 0.5;
        const positionY = ZenHotspotPlugin.OBJECT_POSITION[this.options.verticalAlign] ?? 0.5;

        return {
            left: (width - renderedWidth) * positionX,
            top: (height - renderedHeight) * positionY,
            width: renderedWidth,
            height: renderedHeight,
        };
    }

    _getImageSize() {
        // the ratio of the media is known before the image is loaded
        const ratio = (this.el.dataset.zenHotspotRatio || '').split('/').map(value => parseFloat(value));

        if (ratio.length === 2 && ratio[0] > 0 && ratio[1] > 0) {
            return ratio;
        }

        return [this._image?.naturalWidth, this._image?.naturalHeight];
    }
}
