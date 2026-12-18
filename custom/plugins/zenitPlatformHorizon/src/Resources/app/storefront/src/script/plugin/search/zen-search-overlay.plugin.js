import Backdrop from 'src/utility/backdrop/backdrop.util';

export default class ZenSearchOverlayPlugin extends window.PluginBaseClass {

    static options = {
        parentNodeSelector: '#searchCollapse',
        overlaySearchSelector: '.js-overlay',
        overlaySearchTargetSelector: '.header-search',
        overlaySearchToggleSelector: '.js-search-toggle-btn',
        overlaySearchCloseSelector: '.js-overlay-close',
        overlaySearchFormSelector: '.header-search-input',
        overlaySearchButtonSelector: '.header-search-btn',
        overlaySearchSuggestCloseButtonSelector: '.header-close-btn',
        overlaySearchResultSelector: '.js-search-result',
        overlaySearchDropdownTriggerSelectorSelector: '.js-search-category-toggle-btn',
        overlaySearchDropdownSelector: '.js-search-category-dropdown-list',
        backdropClass: 'overlay-backdrop',
        hiddenClass: 'd-none',
    }

    init() {
        const opts = this.options;

        this._parentNode = document.querySelector(opts.parentNodeSelector);
        this._overlayTarget = document.querySelector(opts.overlaySearchTargetSelector);
        this._overlayClose = document.querySelector(opts.overlaySearchCloseSelector);

        // early exits
        if (!this._parentNode) {
            console.error(`Called selector '${opts.parentNodeSelector}' not found. Can not create overlay search.`);

            return;
        }

        if (!this._overlayTarget) {
            console.error(`Called selector '${opts.overlaySearchTargetSelector}' for the header search not found. Can not create overlay search.`);

            return;
        }

        if (!this._overlayClose) {
            console.error(`Called selector '${opts.overlaySearchCloseSelector}' for the overlay search close button not found. Can not create overlay search. Another plugin may overwrite the twig block layout_header_search_input_group.`);

            return;
        }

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
        this.el.addEventListener('click', this._onClickToggle.bind(this));
        this._overlayClose.addEventListener('click', this._closeEvent.bind(this));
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
        if (!this._exists()) return;

        const selectors = [
            this.options.overlaySearchToggleSelector,
            this.options.overlaySearchFormSelector,
            this.options.overlaySearchButtonSelector,
            this.options.overlaySearchSuggestCloseButtonSelector,
            this.options.overlaySearchResultSelector,
            this.options.overlaySearchDropdownTriggerSelectorSelector,
            this.options.overlaySearchDropdownSelector,
        ];

        // early return if click target matches any of the selectors
        if (selectors.some(selector => event.target.closest(selector))) {
            return;
        }

        // start the remove routine
        this._closeEvent(event);

        this.$emitter.publish('onBodyClick');
    }

    /**
     * Handle 'keydown' event
     * @param {Event} event
     * @private
     */
    _onKeyDown(event) {
        const ESCAPE_KEY = 'Escape'
        
        if (this._exists() === false) return;
        if (event.key !== ESCAPE_KEY) return;

        // start the remove routine
        this._closeEvent(event);

        this.$emitter.publish('onKeyDown');
    }
    /**
     * On clicking the toggle trigger the overlay search
     * shall be created and the backdrop will be created, too
     * @private
     */
    _onClickToggle() {
        // prevents tooltip position bug
        const tooltipEl = this.el.parentNode;
        const tooltip = bootstrap.Tooltip.getOrCreateInstance(tooltipEl);
        tooltip.update();

        Backdrop.create(() => {
            document.body.lastChild.classList.add(this.options.backdropClass);
            this._createOverlay();
        })

        this.$emitter.publish('onClickToggle');
    }

    /**
     * On clicking the toggle trigger (search close button) the overlay
     * search shall be removed and the backdrop element will be removed, too
     * @private
     */
    _closeEvent() {
        this._removeOverlay();
        Backdrop.remove();

        this.$emitter.publish('closeEvent');
    }

    /**
     * Insert the overlay search wrapper to document.body and
     * appends the search element as overlay Target to it and
     * removes the hidden class on close button
     * @private
     */
    _createOverlay() {
        const opts = this.options;
        window.focusHandler?.saveFocusState?.('search-overlay');

        this._registerActiveEvents();

        // create overlay wrapper
        document.body.insertAdjacentHTML('beforeend', this._getTemplate());
        const overlay = document.body.lastChild;

        // move search overlay close node to overlay wrapper
        overlay.appendChild(this._overlayClose);

        // move search node to overlay wrapper
        overlay.appendChild(this._overlayTarget);

        // show close btn
        this._overlayClose.classList.remove(opts.hiddenClass);

        // set focus
        this._setFocus(overlay);

        this.el.setAttribute('aria-expanded', 'true');

        this.$emitter.publish('createOverlay');
    }

    /**
     * Removes the overlay and moves Node Element back to header
     * @private
     */
    _removeOverlay() {
        const opts = this.options;

        this._unregisterActiveEvents();

        if (this._exists() === false) return;
        const overlays = this._getOverlays();

        // in case, there are more than one search overlays... we will close them all
        overlays.forEach(overlay => {
            // hide close btn
            const overlayCloseBtn = overlay.querySelector(opts.overlaySearchCloseSelector);
            overlayCloseBtn.classList.add(opts.hiddenClass);

            // move search overlay close node back to header
            const overlayClose = overlay.querySelector(opts.overlaySearchCloseSelector);
            this._parentNode.appendChild(overlayClose);

            // move search node back to header
            const overlaySearch = overlay.querySelector(opts.overlaySearchTargetSelector);
            this._parentNode.appendChild(overlaySearch);

            // remove empty overlay wrapper
            overlay.remove();

            this.$emitter.publish('removeOverlay');
        })

        window.focusHandler?.resumeFocusState?.('search-overlay');

        this.el.setAttribute('aria-expanded', 'false');

        this.$emitter.publish('removeOverlayAll');
    }

    /**
     * Checks if an overlay already exists
     * @returns {boolean}
     * @private
     */
    _exists() {
        return (document.querySelectorAll(this.options.overlaySearchSelector).length > 0);
    }

    /**
     * Determine list of existing overlays
     * @returns {NodeListOf<Element>}
     * @private
     */
    _getOverlays() {
        return document.querySelectorAll(this.options.overlaySearchSelector);
    }

    /**
     * The overlay HTML template definition
     * @returns {string}
     * @private
     */
    _getTemplate() {
        return '<div class="' + this.options.overlaySearchSelector.substr(1) + '"></div>';
    }

    /**
     * Sets focus on overlay search inout
     * @private
     */
    _setFocus(overlay) {
        const searchInput = overlay.querySelector('input');
        window.focusHandler?.setFocus?.(searchInput);

        this.$emitter.publish('focusInput');
    }
}
