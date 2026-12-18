import ViewportDetection from 'src/helper/viewport-detection.helper';

export default class ZenGalleryImageBorderRadiusPlugin extends window.PluginBaseClass {

    static options = {
        /**
         * Gallery slider image selector
         * @type {string}
         */
        gallerySliderImageSelector: '.gallery-slider-image',

        /**
         * Radius in px to apply the border-radius to the images
         * @type {number|null}
         */
        radius: null,

        /**
         * Array of allowed viewports
         * @type {Array<String>}
         */
        viewports: ['XS', 'SM'],
    };

    init() {
        this._onViewportHasChanged();
        this._registerEvents();
    }

    /**
     * Registers the necessary main event
     *
     * @private
     */
    _registerEvents() {
        document.addEventListener("Viewport/hasChanged", this._onViewportHasChanged.bind(this));
    }

    /**
     * Detects if viewport has changed and executes
     * all necessary methods
     *
     * @private
     */
    _onViewportHasChanged() {
        const opts = this.options;

        if (this._isInAllowedViewports(opts.viewports)) {
            this.applyBorderRadius();
        }
    }

    /**
     * Applies the border-radius to the selected images to improve LCP
     */
    applyBorderRadius() {
        const opts = this.options;
        const images = this.el.querySelectorAll(opts.gallerySliderImageSelector);

        if (!images || !opts.radius) return;

        images.forEach(image => {
            image.style.borderRadius = `${opts.radius}px`;
        });
    }

    /**
     * Checks if the current viewport is in the allowed viewports
     * @param {string[]} allowedViewports - Array of allowed viewport names
     * @returns {boolean}
     * @private
     */
    _isInAllowedViewports(allowedViewports) {
        return allowedViewports.includes(ViewportDetection.getCurrentViewport());
    }
}
