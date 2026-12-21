import Debouncer from 'src/helper/debouncer.helper';

export default class ZenFlyoutFullscreenPlugin extends window.PluginBaseClass {

    static options = {

        headerInnerSelector: '.header-inner',
        /**
         * debounce time
         */
        scrollDebounceTime: 0,
    };

    init() {
        const opts = this.options;
        this._navbarPlugin = window.PluginManager.getPluginInstanceFromElement(this.el, "Navbar");

        if (!this._navbarPlugin) {
            return;
        }

        this._debounceOnScroll = Debouncer.debounce(this._onScroll.bind(this), opts.scrollDebounceTime);
        this._headerInner = this.el.closest(opts.headerInnerSelector);

        this._registerEvents();
    }

    /**
     * Registers the necessary main event
     *
     * @private
     */
    _registerEvents() {
        this._navbarPlugin.$emitter.subscribe('showDropdown.ZenFlyoutFullscreenPlugin', this._onShowDropdown.bind(this));
        this._navbarPlugin.$emitter.subscribe('closeAllDropdowns.ZenFlyoutFullscreenPlugin', this._onCloseDropdown.bind(this));
    }

    _onShowDropdown() {
        // update offset
        this._updateOffset();

        // set events for updating offset
        window.addEventListener('scroll', this._debounceOnScroll, { passive: true });
    }

    _onCloseDropdown() {
        window.removeEventListener('scroll', this._debounceOnScroll, { passive: true });
    }

    /**
     * Update offset in scroll event
     * @private
     */
    _onScroll() {
        // update offset
        this._updateOffset();
    }

    _updateOffset() {
        const rect = this._headerInner.getBoundingClientRect();
        const offset = Math.max(0, Math.round(rect.bottom));

        this.el.style.setProperty('--flyout-top', `${offset}px`);
    }
}
