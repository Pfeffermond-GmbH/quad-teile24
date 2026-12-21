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
         * animation in class
         */
        animationIn: 'js-animate-in',

        /**
         * animation out class
         */
        animationOut: 'js-animate-out',

        /**
         * slider interval
         */
        interval: 10000,
    };

    init() {
        const opts = this.options;

        this._sliderItems = this.el.querySelector(opts.sliderItems);
        this._sliderItem = this.el.querySelectorAll(opts.sliderItem);
        this._counter = 0;
        this._sliderSetTimeout = null;
        this._sliderItemPrev = null;
        this._sliderFirstLoad = false;

        if (this._sliderItem.length > 0) {
            this._registerEvents();
            this._loadSlider();
        }
    }

    _registerEvents() {
        const collapse = this.el.closest('.collapse');

        if (!collapse) {
            return;
        }

        // Animations don't run while the slider is hidden, so the slider pauses
        // in a collapsed top bar and starts again with the first item on opening.
        collapse.addEventListener('hide.bs.collapse', (event) => {
            if (event.target === collapse) {
                clearTimeout(this._sliderSetTimeout);
            }
        });

        collapse.addEventListener('show.bs.collapse', (event) => {
            if (event.target === collapse) {
                this._restartSlider();
            }
        });
    }

    _restartSlider() {
        const opts = this.options;

        clearTimeout(this._sliderSetTimeout);

        this._sliderItem.forEach((item) => {
            item.classList.remove(opts.animationIn, opts.animationOut);
        });

        this._counter = 0;
        this._sliderItemPrev = null;
        this._sliderFirstLoad = false;

        this._loadSlider();
    }

    _loadSlider() {
        const opts = this.options;

        clearTimeout(this._sliderSetTimeout);
        this._sliderSetTimeout = setTimeout(this._buildSlider.bind(this), this._sliderFirstLoad ? opts.interval : 100);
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
}
