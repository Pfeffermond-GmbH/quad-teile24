import Debouncer from 'src/helper/debouncer.helper';

export default class ZenScrollUpPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * debounce time for the scroll event
         */
        scrollDebounceTime: 150,

        /**
         * scroll up button selector
         */
        buttonSelector: '.js-scroll-up-button',

        /**
         * scroll up button visible at position
         */
        visiblePos: 250,
        visibleCls: 'is-visible',
    };

    init() {
        this._button = this.el.querySelector(this.options.buttonSelector);

        this._assignDebouncedOnScrollEvent();
        this._registerEvents();
    }

    /**
     * registers all needed events
     *
     * @private
     */
    _registerEvents() {
        if (this._button) {
            this._toggleVisibility();
        }

        document.addEventListener('scroll', this._debouncedOnScroll, false);
    }

    /**
     * debounce is required to ensure the callback gets executed when scrolling ends
     *
     * @return {Function}
     * @private
     */
    _assignDebouncedOnScrollEvent() {
        this._debouncedOnScroll = Debouncer.debounce(this._toggleVisibility.bind(this), this.options.scrollDebounceTime);
    }

    /**
     * toggle visibility scroll-up button
     *
     * @private
     */
    _toggleVisibility() {
        if (!this._button) {
            return;
        }

        let scrollHeight = Math.max(
            document.body.scrollHeight, document.documentElement.scrollHeight,
            document.body.offsetHeight, document.documentElement.offsetHeight,
            document.body.clientHeight, document.documentElement.clientHeight
        );

        if (window.scrollY > this.options.visiblePos && (window.scrollY + window.innerHeight) < scrollHeight) {
            this._button.classList.add(this.options.visibleCls);
        } else {
            this._button.classList.remove(this.options.visibleCls);
        }

        this.$emitter.publish('toggleVisibility');
    }
}
