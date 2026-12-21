import DeviceDetection from 'src/helper/device-detection.helper';
import ViewportDetection from 'src/helper/viewport-detection.helper';

export default class ZenGalleryGridPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * Active class
         */
        activeClass: 'js-gallery-grid',

        /**
         * Gallery grid selector
         */
        galleryGridSelector: '.gallery-grid',

        /**
         * Zoom Modal selector
         */
        zoomModalSelector: '[data-zoom-modal]',

        /**
         * selector to trigger the image zoom modal
         */
        triggerSelector: 'img',
        triggerSelectorCanvas: 'canvas',

        /**
         * Selector for the gallery slider inside the modal
         */
        zoomModalGallerySliderSelector: '[data-modal-gallery-slider]',

        /**
         * Magnifier selector
         */
        magnifierSelector: '[data-magnifier]',

        /**
         * magnifier trigger image container selector
         *
         */
        magnifierContainerSelector: '.js-magnifier-container',

        /**
         * base-slider selector that carries the magnifier zoom container class in slider mode
         * needed to strip the oversized zoom container in grid mode
         */
        baseSliderSelector: '.gallery-slider.base-slider',

        /**
         * magnifier zoom container class
         */
        zoomImageContainerClass: 'js-magnifier-zoom-image-container',
    };

    init() {
        const opts = this.options;

        const zoomModal = this.el.querySelector(opts.zoomModalSelector);
        const magnifier = this.el.parentElement.querySelector(opts.magnifierSelector);

        if (magnifier) {
            this._magnifierPlugin = window.PluginManager.getPluginInstanceFromElement(magnifier, "Magnifier");
        }

        if (zoomModal) {
            this._zoomModalPlugin = window.PluginManager.getPluginInstanceFromElement(zoomModal, "ZoomModal");
        }

        this._galleryGrid = this.el.querySelector(opts.galleryGridSelector);
        if (!this._galleryGrid) return;
        this._zoomModalTriggers = this._galleryGrid.querySelectorAll([opts.triggerSelector, opts.triggerSelectorCanvas]);
        this._gallerySliderPlugin = window.PluginManager.getPluginInstanceFromElement(this.el, 'GallerySlider');
        this._currentSliderIndex = 0;

        // is the magnifier configured to render over the gallery?
        this._magnifierOverGallery = !!(this._magnifierPlugin && this._magnifierPlugin.options.magnifierOverGallery);

        this._prepareMagnifierOverGallery();

        this._registerEvents();
    }

    /**
     * Registers the necessary main event
     *
     * @private
     */
    _registerEvents() {
        // register event listeners for the first time
        this._onViewportHasChanged();

        document.addEventListener("Viewport/hasChanged", this._onViewportHasChanged.bind(this));

        if (this._zoomModalPlugin) {
            this._onZoomModalShowSubscriber();
        }

        this.$emitter.publish('registerEvents');
    }

    /**
     * Detects if viewport has changed and executes
     * all necessary methods
     *
     * @private
     */
    _onViewportHasChanged() {
        const opts = this.options;

        if (this._isInAllowedViewports()) {
            this.el.classList.add(opts.activeClass);
            this._registerMagnifierMouseMoveEvents();
            this._registerZoomModalTriggerEvents();
        } else {
            this.el.classList.remove(opts.activeClass);
            this._unregisterMagnifierMouseMoveEvents();
            this._unregisterZoomModalTriggerEvents();
        }

        this.$emitter.publish('onViewportHasChanged');
    }

    /**
     * Registers events for the zoom modal
     * @private
     */
    _registerZoomModalTriggerEvents() {
        const event = (DeviceDetection.isTouchDevice()) ? 'touchstart' : 'mouseenter';

        // ... prevent multiple events
        this._unregisterZoomModalTriggerEvents();

        this._zoomModalTriggers.forEach((trigger, index) => {
            trigger.addEventListener(event, this._onHoverZoomModalTrigger.bind(this, index));
        });

        this.$emitter.publish('registerZoomModalTriggerEvents');
    }

    /**
     * Registers events for the zoom modal
     *
     * @private
     */
    _unregisterZoomModalTriggerEvents() {
        const event = (DeviceDetection.isTouchDevice()) ? 'touchstart' : 'mouseenter';

        this._zoomModalTriggers.forEach(trigger => {
            trigger.removeEventListener(event, this._onHoverZoomModalTrigger.bind(this))
        });

        this.$emitter.publish('unregisterZoomModalTriggerEvents');
    }

    /**
     * Sets the active slide on mouseenter event
     * to get correct image on zoom modal
     *
     * @private
     */
    _onHoverZoomModalTrigger(index) {
        this._currentSliderIndex = index;

        // set active slide
        this._gallerySliderPlugin._slider.goTo(this._currentSliderIndex);

        // ... prevent zoom modal events on zoom modal
        this._unregisterZoomModalTriggerEvents();

        this.$emitter.publish('onClickZoomModal');
    }

    /**
     * Registers events for the magnifier grid
     *
     * @private
     */
    _registerMagnifierMouseMoveEvents() {
        if (this._magnifierPlugin) {
            this._imageContainers = this.el.querySelectorAll(this.options.magnifierContainerSelector);

            this._imageContainers.forEach(imageContainer => {
                imageContainer.addEventListener('mouseenter', this._onMagnifierMouseMove.bind(this, imageContainer), false);
            });
        }

        this.$emitter.publish('registerMagnifierMouseMoveEvents');
    }

    _unregisterMagnifierMouseMoveEvents() {
        if (this._magnifierPlugin) {
            this._imageContainers = this.el.querySelectorAll(this.options.magnifierContainerSelector);

            this._imageContainers.forEach(imageContainer => {
                imageContainer.removeEventListener('mouseenter', this._onMagnifierMouseMove.bind(this, imageContainer), false);
            });
        }

        this.$emitter.publish('unregisterMagnifierMouseMoveEvents');
    }

    /**
     * Strips the oversized zoom container off the base-slider so the core
     * magnifier no longer renders the zoom image across the whole grid.
     * The hovered item becomes the zoom container instead (see _onMagnifierMouseMove).
     *
     * @private
     */
    _prepareMagnifierOverGallery() {
        if (!this._magnifierOverGallery) {
            return;
        }

        const opts = this.options;

        const baseSlider = this.el.querySelector(opts.baseSliderSelector);
        if (baseSlider) {
            baseSlider.classList.remove(opts.zoomImageContainerClass);
        }

        // the core magnifier resolved the base-slider as its single zoom
        // container in init(). Re-target it to the first grid item as a safe default;
        // the hovered item takes over on mouseenter (see _onMagnifierMouseMove).
        this._magnifierPlugin._zoomImageContainer = this._galleryGrid.querySelector(opts.magnifierContainerSelector);
    }

    /**
     * Points the magnifier zoom container to the currently hovered item,
     * so the generated .magnifier-zoom-image matches the size of that image.
     *
     * @private
     */
    _onMagnifierMouseMove(imageContainer) {
        if (this._magnifierOverGallery) {
            this._magnifierPlugin._zoomImageContainer = imageContainer;
        }
    }

    /**
     * Subscribes to the modalShow event to call method,
     * when modal is opened and shown
     * @private
     */
    _onZoomModalShowSubscriber() {
        this._zoomModalPlugin.$emitter.subscribe('initSlider.ZenGalleryGridPlugin', this._onZoomModalShow.bind(this));
    }

    /**
     * Registers events for the zoom modal
     * to set active slide
     * @private
     */
    _onZoomModalShow(event) {
        const opts = this.options;

        if ("modal" in event.detail) {
            const gallerySlider = this.el.querySelector(opts.zoomModalGallerySliderSelector);
            this._zoomGallerySliderPlugin = window.PluginManager.getPluginInstanceFromElement(gallerySlider, 'GallerySlider');

            // set active slide
            this._zoomGallerySliderPlugin._slider.goTo(this._currentSliderIndex);
        }

        this.$emitter.publish('onZoomModalShow');
    }

    /**
     * Returns if the browser is in the allowed viewports
     * @returns {boolean}
     * @private
     */
    _isInAllowedViewports() {
        return (ViewportDetection.isLG() || ViewportDetection.isXL() || ViewportDetection.isXXL());
    }
}
