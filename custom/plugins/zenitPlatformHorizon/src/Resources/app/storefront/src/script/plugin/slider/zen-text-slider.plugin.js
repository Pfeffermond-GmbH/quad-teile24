export default class ZenTextSliderPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * text slider items selector
         */
        sliderItems: '.text-slider-items',

        /**
         * text slider item selector
         */
        sliderItem: '.text-slider-item',

        /**
         * text slider item selector
         */
        sliderItemEntry: '.item-entry',

        /**
         * animation in class
         */
        animationIn: 'js-animate-in',

        /**
         * animation out class
         */
        animationOut: 'js-animate-out',

        /**
         * ID selector for the collapse toggler target
         *
         * @type {String}
         */
        collapseTarget: '#topBarCollapse',

        /**
         * helperclass to get non-collapsed height of a collapsed element
         */
        hidden: 'js-hidden',

        /**
         * slider interval
         */
        interval: 10000,
    };

    init() {
        const opts = this.options;

        this._sliderItems = this.el.querySelector(opts.sliderItems);
        this._sliderItem = this.el.querySelectorAll(opts.sliderItem);
        this._sliderItemEntry = this.el.querySelectorAll(opts.sliderItemEntry);
        this._counter = 0;
        this._sliderSetTimeout = null;
        this._sliderSetTimeoutResize = null;
        this._sliderItemPrev = null;
        this._sliderFirstLoad = false;

        if (this._sliderItem.length > 0) {
            this._registerEvents();
        }
    }

    _registerEvents() {
        const shownEvent = 'shown.bs.collapse';
        const collapseTarget = document.querySelector(this.options.collapseTarget);

        document.fonts.ready.then(() => {
            this._getHolderDimension();
            this._loadSlider();
        });

        // rebuild slider on collapse show event
        if (!collapseTarget) return;
        collapseTarget.addEventListener(shownEvent, () => {
            this._rebuildSlider();
        });

        window.addEventListener('resize', this._resizeHandler.bind(this));
        window.addEventListener('orientationchange', this._resizeHandler.bind(this));
    }

    _getHolderDimension() {
        const itemsHeight = [];
        const itemsWidth = [];

        /* ... must be set so that a clientWidth can be determined */
        this.el.style.flexGrow = "1";
        this.el.style.height = 'auto';
        this.el.style.maxWidth = 'none';

        for (let i = 0; i < this._sliderItemEntry.length; i++) {
            itemsHeight.push(this._sliderItemEntry[i].clientHeight);
            itemsWidth.push(this._sliderItemEntry[i].clientWidth + 1);
        }

        this.el.style.height = Math.max.apply(null, itemsHeight) + 'px';
        this.el.style.maxWidth = Math.max.apply(null, itemsWidth) + 'px';
        this.el.style.flexGrow = "0";
    }

    _loadSlider() {
        const opts = this.options;

        clearTimeout(this._sliderSetTimeout);
        this._sliderSetTimeout = setTimeout(this._buildSlider.bind(this), this._sliderFirstLoad ? opts.interval : 100);
    }

    _resizeHandler() {
        clearTimeout(this._sliderSetTimeout);
        clearTimeout(this._sliderSetTimeoutResize);
        this._sliderSetTimeoutResize = setTimeout(this._rebuildSlider.bind(this), 50);
    }

    _buildSlider() {
        const opts = this.options;

        this._sliderFirstLoad = true;

        if (this._sliderItemPrev !== null) {
            this._sliderItemPrev.classList.add(opts.animationOut);
        }

        const sliderItemNext = this._sliderItems.children[this._counter];
        sliderItemNext.classList.remove(opts.animationOut);
        sliderItemNext.classList.add(opts.animationIn);

        this._sliderItemPrev = sliderItemNext;

        if (this._counter === this._sliderItem.length - 1) {
            this._counter = 0;
        } else {
            this._counter++;
        }

        this._loadSlider();
    }

    _rebuildSlider() {
        const sliderItems = this._getSliderItems();

        // remove all animation classes before rebuild
        sliderItems.forEach(sliderItem => {
            sliderItem.classList.remove(this.options.animationIn);
            sliderItem.classList.remove(this.options.animationOut);
        });

        // reset slider index to first item
        this._counter = 0;

        // get holder height
        this._getHolderDimension();

        this._buildSlider();
    }

    /**
     * Determine list of existing overlays
     * @returns {NodeListOf<Element>}
     * @private
     */
    _getSliderItems() {
        return document.querySelectorAll(this.options.sliderItem);
    }
}
