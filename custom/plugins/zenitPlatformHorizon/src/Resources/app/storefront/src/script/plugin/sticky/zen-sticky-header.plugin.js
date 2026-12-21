import ViewportDetection from 'src/helper/viewport-detection.helper';

export default class ZenStickyHeaderPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * sticky offset value
         */
        scrollOffset: null,

        /**
         * auto hide option value
         */
        autoHide: true,

        /**
         * debounce time
         */
        scrollDebounceTime: 50,

        /**
         * minimum scroll distance in px from the last turning point to switch direction
         */
        scrollTolerance: 10,

        /**
         * sticky class, which is used bei shopware core
         */
        swStickyClass: 'fixed-top',

        /**
         * sticky class
         */
        stickyClass: 'js-header-sticky',

        /**
         * sticky up class
         */
        stickyUpClass: 'js-header-sticky-up',

        /**
         * sticky up class
         */
        stickyDownClass: 'js-header-sticky-down',

        /**
         * sticky up class
         */
        stickyInitialDownClass: 'js-header-sticky-initial-down',

        /**
         * sticky hide class
         */
        stickyHideClass: 'js-header-sticky-hide',

        /**
         * sticky initial hidden class
         */
        stickyInitialHiddenClass: 'js-header-sticky-initial-hidden',

        /**
         * string of allowed viewports
         * array would be merged, but default value should be overwritten
         */
        viewports: '["LG", "XL", "XXL"]'
    };

    init() {
        const opts = this.options;

        this.el.classList.add(opts.swStickyClass);
        this._scrollParent = window;
        this._currentPosition = this._calculateScrollPosition();
        this._turnPosition = this._currentPosition;
        this._direction = null;
        this._headerInnerRect = this.el.children[0].getBoundingClientRect();
        this._scrollUpOffset = this._headerInnerRect.top + window.scrollY;

        // convert the string to array
        this._allowedViewports = Array.isArray(opts.viewports) ? opts.viewports : JSON.parse(opts.viewports || "[]");

        // early exit
        if (!this._allowedViewports) return;

        this._registerEvents();
    }

    _registerEvents() {
        this.scrollListener = this._throttle(this._onScroll.bind(this), this.options.scrollDebounceTime, true);

        document.addEventListener('Viewport/hasChanged', this._onViewportHasChanged.bind(this));

        // if the current viewport is not allowed return
        if (this._isInAllowedViewports() === false) return;

        this._scrollParent.addEventListener('scroll', this.scrollListener);
    }

    /**
     * If viewport has changed reinit the plugin
     * @private
     */
    _onViewportHasChanged() {
        // if the current viewport is not allowed return
        if (this._isInAllowedViewports() === false) {
            this.destroy();
        } else {
            this.el.classList.add(this.options.swStickyClass);
            this._scrollParent.addEventListener('scroll', this.scrollListener);
        }
    }

    _onScroll() {
        const opts = this.options;
        const newPosition = this._calculateScrollPosition();
        const maxPosition = document.documentElement.scrollHeight - window.innerHeight;

        // ignore overscroll bounce
        if (newPosition < 0 || newPosition > maxPosition) return;

        // need to calc the heights and offset in scroll because after initial loading, the header height could differ because of collapse top bar
        this._headerInnerRect = this.el.children[0].getBoundingClientRect();
        this._headerHeight = this._headerInnerRect.height;
        this._scrollDownOffset = opts.scrollOffset ? parseInt(opts.scrollOffset, 10) : this._headerHeight + this._headerInnerRect.top + window.scrollY;

        if (newPosition < this._currentPosition && newPosition <= this._scrollUpOffset) {
            this._unstick();
            this._turnPosition = newPosition;
        } else {
            this._updateDirection(newPosition);
        }

        if (newPosition > this._scrollDownOffset && newPosition > this._scrollUpOffset) {
            this._stick();
        }

        // stickyHideClass should be set after header is passed
        if (opts.autoHide) {
            if (newPosition > this._headerHeight) {
                this.el.classList.add(opts.stickyHideClass);
            }
        }

        this._currentPosition = newPosition;

        this.$emitter.publish('onScroll');
    }

    _calculateScrollPosition() {
        const doc = document.documentElement;
        return (window.pageYOffset || doc.scrollTop) - (doc.clientTop || 0);
    }

    /**
     * Switches the direction only after scrollTolerance px from the last turning point,
     * so small counter-movements (e.g. on releasing a touch scroll) are ignored
     *
     * @param {number} newPosition
     * @private
     */
    _updateDirection(newPosition) {
        const distance = newPosition - this._turnPosition;

        // still moving in the current direction, so the turning point moves along
        if ((this._direction === 'up' && distance < 0) || (this._direction === 'down' && distance > 0)) {
            this._turnPosition = newPosition;
            return;
        }

        if (Math.abs(distance) < this.options.scrollTolerance) return;

        this._turnPosition = newPosition;

        if (distance < 0) {
            this._onScrollUp();
        } else {
            this._onScrollDown();
        }
    }

    _onScrollUp() {
        const opts = this.options;

        this._direction = 'up';

        this.el.classList.remove(opts.stickyDownClass);
        this.el.classList.add(opts.stickyUpClass);

        if (opts.autoHide) {
            this.el.classList.remove(opts.stickyInitialHiddenClass);
        }

        this.$emitter.publish('onScrollUp');
    }

    _onScrollDown() {
        const opts = this.options;

        this._direction = 'down';

        this.el.classList.remove(opts.stickyUpClass);
        this.el.classList.add(opts.stickyDownClass);

        this.$emitter.publish('onScrollDown');
    }

    _stick() {
        const opts = this.options;
        const newPosition = this._calculateScrollPosition()

        // already sticked
        if (this.el.classList.contains(opts.stickyClass) ) {
            return;
        }

        // get height of the element to prevent jumping content
        this.el.style.minHeight = this.el.offsetHeight + 'px';

        this.el.classList.add(opts.stickyClass);

        // stickyInitialHiddenClass should be set only if position > header height
        if (opts.autoHide) {
            if (newPosition > this._headerHeight) {
                this.el.classList.add(opts.stickyInitialHiddenClass);
            }
        }

        // the direction may still be unset within the scroll tolerance
        if (this._direction === null) {
            this._turnPosition = newPosition;
            this._onScrollDown();
        }

        this.$emitter.publish('stick');
    }

    _unstick() {
        const opts = this.options;

        // already unsticked
        if ( !this.el.classList.contains(opts.stickyClass) ) {
            return;
        }

        this.el.classList.remove(opts.stickyClass);
        this.el.classList.remove(opts.stickyUpClass);
        this.el.classList.remove(opts.stickyHideClass);
        this.el.classList.remove(opts.stickyInitialHiddenClass);
        this._direction = null;

        //set timeout to make transition work to prevent header jumping
        let headerInner = this.el.querySelector('.header-inner');
        if (headerInner) {
            headerInner.style.marginTop = '0px'

            setTimeout(() => {
                headerInner.style.marginTop = null;
            }, 10);
        }

        this.el.style.minHeight = '0px';

        this.$emitter.publish('unstick');
    }

    /**
     * Returns if the browser is in the allowed viewports
     * @returns {boolean}
     * @private
     */
    _isInAllowedViewports() {
        return ( !!this._allowedViewports.includes(ViewportDetection.getCurrentViewport()))
    }

    /**
     * Throttles any given function
     *
     * @param {Function} callback
     * @param {int} delay
     * @param {boolean} trailing
     *
     * @returns {Function}
     */
    _throttle(callback, delay, trailing = false) {
        let inThrottle;

        return (...args) => {
            if (!inThrottle) {
                callback.apply(callback, ...args);
                inThrottle = setTimeout(
                    function() {
                        inThrottle = false

                        if ( trailing ) {
                            callback.apply(callback, ...args);
                        }

                    }, delay);
            }
        };
    }

    destroy() {
        const opts = this.options;

        this._unstick();
        this.el.classList.remove(opts.stickyUpClass);
        this.el.classList.remove(opts.stickyDownClass);
        this.el.classList.remove(opts.swStickyClass);
        this._scrollParent.removeEventListener('scroll', this.scrollListener);
    }
}