export default class ZenSearchExpandablePlugin extends window.PluginBaseClass {

    static options = {
        /**
         * CSS selector for the toggler target
         *
         * @type {String}
         */
        searchWidgetCollapseTarget: '#searchCollapse',

        /**
         * CSS selector for the search icon
         *
         * @type {String}
         */
        searchWidgetSearchIcon: '.icon-search',

        /**
         * CSS selector for the main header
         *
         * @type {String}
         */
        headerSelector: '.header-main',

        /**
         * CSS selector for the close icon
         *
         * @type {String}
         */
        searchWidgetCloseIcon: '.icon-x',

        searchWidgetOpenedClass: 'js-search-open',

        hiddenClass: 'd-none',
    }

    init() {
        const opts = this.options;

        this._collapseTarget = document.querySelector(opts.searchWidgetCollapseTarget);
        this._iconSearch = this.el.querySelector(opts.searchWidgetSearchIcon);
        this._iconClose = this.el.querySelector(opts.searchWidgetCloseIcon);
        this._header = document.querySelector(opts.headerSelector);

        this.onBodyClick = this._onBodyClick.bind(this);
        this.onKeyDown = this._onKeyDown.bind(this);

        this._registerEvents();
    }

    /**
     * Register events to handle opening the Overlay Search
     * by clicking a defined trigger selector
     * @private
     */
    _registerEvents() {
        const opts = this.options;
        const hiddenEvent = 'hide.bs.collapse';
        const shownEvent = 'show.bs.collapse';

        this._collapseTarget.addEventListener(hiddenEvent, () => {
            this._iconSearch.classList.remove(opts.hiddenClass);
            this._iconClose.classList.add(opts.hiddenClass);
            this._header.classList.remove(opts.searchWidgetOpenedClass);
            this._unregisterActiveEvents();
            window.focusHandler?.resumeFocusState?.('search-expandable');
        });

        this._collapseTarget.addEventListener(shownEvent, () => {
            this._iconSearch.classList.add(opts.hiddenClass);
            this._iconClose.classList.remove(opts.hiddenClass);
            this._header.classList.add(opts.searchWidgetOpenedClass);
            this._registerActiveEvents();
            window.focusHandler?.saveFocusState?.('search-expandable');
        });
    }

    _registerActiveEvents() {
        document.body.addEventListener('click', this.onBodyClick);
        document.addEventListener('keydown', this.onKeyDown);
    }

    _unregisterActiveEvents() {
        document.body.removeEventListener('click', this.onBodyClick);
        document.removeEventListener('keydown', this.onKeyDown);
    }

    /**
     * Close/remove the overlay search if user
     * clicks outside the form or the results popover
     * @param {Event} event
     * @private
     */
    _onBodyClick(event) {
        // early return if click target is the search form or any of it's children
        if (event.target.closest(this.options.searchWidgetCollapseTarget)) return;

        // start the remove routine
        this._closeSearch();

        this.$emitter.publish('onBodyClick');
    }

    /**
     * Handle 'keydown' event
     * @param {Event} event
     * @private
     */
    _onKeyDown(event) {
        const ESCAPE_KEY = 'Escape'

        if (event.key !== ESCAPE_KEY) return;
        event.preventDefault();

        // start the remove routine
        this._closeSearch();

        this.$emitter.publish('onKeyDown');
    }

    _closeSearch() {
        const bsCollapse = bootstrap.Collapse.getInstance(this._collapseTarget);
        bsCollapse.hide();

        this.$emitter.publish('closeSearch');
    }
}
