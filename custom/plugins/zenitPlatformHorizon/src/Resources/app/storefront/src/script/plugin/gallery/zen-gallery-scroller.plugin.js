import DeviceDetection from 'src/helper/device-detection.helper';
import Debouncer from 'src/helper/debouncer.helper';
import ViewportDetection from 'src/helper/viewport-detection.helper';

export default class ZenGalleryScrollerPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * Active class
         */
        activeClass: 'js-gallery-scroller',

        /**
         * Gallery grid selector
         */
        galleryScrollerSelector: '.gallery-scroller',

        /**
         * Gallery Slider Item selector
         */
        gallerySliderItemSelector: '.gallery-scroller .gallery-slider-item',

        /**
         * Thumbnails Item selector
         */
        thumbnailsSelector: '.gallery-slider-thumbnails-container .gallery-slider-thumbnails-item',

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
         */
        magnifierContainerSelector: '.js-magnifier-container',

        /**
         * base-slider selector that carries the magnifier zoom container class in slider mode
         * needed to strip the oversized zoom container in scroller mode
         */
        baseSliderSelector: '.gallery-slider.base-slider',

        /**
         * magnifier zoom container class
         */
        zoomImageContainerClass: 'js-magnifier-zoom-image-container',

        /**
         * Sticky Header selector
         * ... needed to check if sticky header is active
         */
        stickyHeaderSelector: '.header-main[data-zen-sticky-header]',

        /**
         * debounce time
         */
        scrollDebounceTime: 100,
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

        this._galleryScroller = this.el.querySelector(opts.galleryScrollerSelector);
        if (!this._galleryScroller) return;
        this._zoomModalTriggers = this._galleryScroller.querySelectorAll([opts.triggerSelector, opts.triggerSelectorCanvas]);
        this._gallerySliderItems = Array.from(this.el.querySelectorAll(opts.gallerySliderItemSelector));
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
            this._registerGalleryScrollerEvents();
            this._registerZoomModalTriggerEvents();
            this._registerMagnifierMouseEnterEvents();
        } else {
            this.el.classList.remove(opts.activeClass);
            this._unregisterGalleryScrollerEvents();
            this._unregisterZoomModalTriggerEvents();
            this._unregisterMagnifierMouseEnterEvents();
        }

        this.$emitter.publish('onViewportHasChanged');
    }

    /**
     * Registers events for the zoom modal
     * @private
     */
    _registerZoomModalTriggerEvents() {
        const event = (DeviceDetection.isTouchDevice()) ? 'touchstart' : 'mouseenter';

        // prevent multiple events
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

        // prevent zoom modal events on zoom modal
        this._unregisterZoomModalTriggerEvents();

        this.$emitter.publish('onClickZoomModal');
    }

    /**
     * Registers events for the gallery scroller
     * to check the scroll position
     * to set scroll to image event
     * @private
     */
    _registerGalleryScrollerEvents() {
        const opts = this.options,
            scrollEvent = "scroll",
            clickEvent = 'click';

        this.el.classList.add(opts.activeClass);

        this._debounceOnScroll = Debouncer.debounce(this._onScroll.bind(this), opts.scrollDebounceTime);
        document.addEventListener(scrollEvent, this._debounceOnScroll, false);

        // collect thumbnails again, as they may have been
        // destroyed and rebuilt during the viewport change
        this._thumbnails = this.el.querySelectorAll(opts.thumbnailsSelector);

        if (this._thumbnails) {
            this._thumbnails.forEach((thumbnail, index) => {
                thumbnail.addEventListener(clickEvent, this._scrollToImg.bind(this, index));
            })
        }

        this.$emitter.publish('registerGalleryScrollerEvents');
    }

    _unregisterGalleryScrollerEvents() {
        const opts = this.options;

        this.el.classList.remove(opts.activeClass);
        document.removeEventListener("scroll", this._debounceOnScroll, false);

        this.$emitter.publish('unregisterGalleryScrollerEvents');
    }

    /**
     * Checks whether more than half of the image is in the viewport
     * and force toggles class by index of elements
     * @private
     */
    _onScroll() {
        let current = this._gallerySliderItems.reduce((counter, element) => element.getBoundingClientRect().top + element.clientHeight / 2 <= 0 ? counter + 1 : counter, 0);
        this._currentSliderIndex = current;

        // set active slide
        this._gallerySliderPlugin._slider.goTo(this._currentSliderIndex);
    }

    /**
     * Scrolls to the image by thumbnail index
     * stickyHeader is taken into account for the calculation
     * @private
     */
    _scrollToImg(index) {
        const opts = this.options;
        let _item = this._gallerySliderItems[index];
        this._currentSliderIndex = index;

        const stickyHeader = document.querySelector(opts.stickyHeaderSelector);
        const offset = stickyHeader ? stickyHeader.offsetHeight : 0;

        window.scrollTo({
            top: window.scrollY + _item.getBoundingClientRect().top - offset,
            behavior: "smooth"
        })

        this.$emitter.publish('scrollToImg');
    }

    /**
     * Strips the oversized zoom container off the base-slider so the core
     * magnifier no longer renders the zoom image across the whole scroller.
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
        // container in init(). Re-target it to the first scroller item as a safe default;
        // the hovered item takes over on mouseenter (see _onMagnifierMouseMove).
        this._magnifierPlugin._zoomImageContainer = this._gallerScroller.querySelector(opts.magnifierContainerSelector);
    }

    /**
     * Registers mouseenter events on each image item to point the magnifier
     * zoom container to the hovered item.
     *
     * @private
     */
    _registerMagnifierMouseEnterEvents() {
        if (!this._magnifierOverGallery) {
            return;
        }

        // ... prevent multiple events
        this._unregisterMagnifierMouseEnterEvents();

        this._imageContainers = this.el.querySelectorAll(this.options.magnifierContainerSelector);
        this._imageContainers.forEach(imageContainer => {
            imageContainer.addEventListener('mouseenter', this._onMagnifierMouseMove.bind(this, imageContainer), false);
        });

        this.$emitter.publish('registerMagnifierMouseEnterEvents');
    }

    _unregisterMagnifierMouseEnterEvents() {
        if (!this._imageContainers) {
            return;
        }

        this._imageContainers.forEach(imageContainer => {
            imageContainer.removeEventListener('mouseenter', this._onMagnifierMouseMove.bind(this, imageContainer), false);
        });

        this.$emitter.publish('unregisterMagnifierMouseEnterEvents');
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
        this._zoomModalPlugin.$emitter.subscribe('initSlider.ZenGalleryScrollerPlugin', this._onZoomModalShow.bind(this));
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
