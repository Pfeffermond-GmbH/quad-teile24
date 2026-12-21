import ViewportDetection from 'src/helper/viewport-detection.helper';

export default class ZenStickyPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * sticky class
         */
        stickyClass: 'js-sticky',

        /**
         * CSS selector for header inner
         *
         * @type {String}
         */
        headerInnerSelector: '.header-inner',

        /**
         * minimal header class
         */
        minimalHeaderClass: 'js-has-minimal-header',

        /**
         * CSS selector for minimal header
         *
         * @type {String}
         */
        minimalHeaderSelector: '.header-minimal',

        /**
         * CSS selector for collapse elements
         *
         * @type {String}
         */
        collapseSelector: 'data-bs-toggle="collapse"',

        /**
         * string of allowed viewports
         * array would be merged, but default value should be overwritten
         */
        viewports: '["LG", "XL", "XXL"]',

        /**
         * force sticky functionality
         */
        forced: true,

        /**
         * checks if the height is lower than the header
         */
        checkHeight: true,
    };

    init() {
        const opts = this.options;

        // convert the string to array
        this._allowedViewports = Array.isArray(opts.viewports) ? opts.viewports : JSON.parse(opts.viewports || "[]");

        // if the current viewport is not allowed return
        if (this._isInAllowedViewports() === false) return;

        this._headerInner = document.querySelector(opts.headerInnerSelector);

        this._onViewportHasChangedHandler();
        this._registerEvents();
    }

    _registerEvents() {
        const shownEvent = 'shown.bs.collapse';
        const hiddenEvent = 'hidden.bs.collapse';

        document.addEventListener('Viewport/hasChanged', this._onViewportHasChangedHandler.bind(this));
        window.addEventListener('orientationchange', this._onViewportHasChangedHandler.bind(this));

        // recalculate, if there is any collapsible content
        this._triggerEls = this.el.querySelectorAll(`[${this.options.collapseSelector}]`);
        if (this._triggerEls) {
            this._triggerEls.forEach(collapseTriggers => {
                const targetSelector = collapseTriggers.dataset['dataBsTarget'];
                const target = this.el.querySelector(targetSelector);

                if (!target) return;
                target.addEventListener(shownEvent, () => this._reInitialize());
                target.addEventListener(hiddenEvent, () => this._reInitialize());
            });
        }
    }

    _onViewportHasChangedHandler() {
        if (this._isInAllowedViewports() === false) {
            this.destroy();
        } else {
            this._initialize();
        }
    }

    _initialize() {
        const opts = this.options;

        if (this._hasLowerHeight() || opts.checkHeight === false) {
            this._setSticky(opts.forced);
        }

        if (this._hasMinimalHeader()) {
            this.el.classList.add(opts.minimalHeaderClass);
        }
    }

    _reInitialize() {
        const opts = this.options;

        if (this._hasLowerHeight() || opts.checkHeight === false) {
            this._setSticky(opts.forced);
        } else {
            this.el.classList.remove(opts.stickyClass);
        }
    }

    /**
     * Returns if the element is lower than viewport height
     * @returns {boolean}
     * @private
     */
    _hasLowerHeight() {
        const availableHeight = this._headerInner ? window.innerHeight - this._headerInner.offsetHeight - 24 : window.innerHeight - 24; // -24 = aware of $spacer-lg

        return (availableHeight > this.el.offsetHeight)
    }

    /**
     * Returns if the minimal header is detected in document
     * @returns {boolean}
     * @private
     */
    _hasMinimalHeader() {
        return ( !!document.querySelector(this.options.minimalHeaderSelector))
    }

    /**
     * Sets the sticky class.
     * If forced is true the class is set even if overflow:hidden occurs in one or more parent elements.
     * It is then set to overflow:visible to force sticky functionality.
     * @private
     */
    _setSticky(forced) {
        const opts = this.options;
        let currentElement = this.el.parentElement;
        let overflowHiddenFound = false;

        while (currentElement && currentElement !== document.body) {
            if (getComputedStyle(currentElement).overflow === 'hidden') {

                if (forced) {
                    currentElement.style.overflow = 'visible';
                } else {
                    overflowHiddenFound = true;
                    break;
                }
            }

            currentElement = currentElement.parentElement;
        }

        if (!overflowHiddenFound) {
            this.el.classList.add(opts.stickyClass);
        }
    }

    /**
     * Returns if the browser is in the allowed viewports
     * @returns {boolean}
     * @private
     */
    _isInAllowedViewports() {
        return ( !!this._allowedViewports.includes(ViewportDetection.getCurrentViewport()) )
    }

    destroy() {
        const opts = this.options;

        this.el.classList.remove(opts.stickyClass);
        this.el.classList.remove(opts.minimalHeaderClass);
    }
}
