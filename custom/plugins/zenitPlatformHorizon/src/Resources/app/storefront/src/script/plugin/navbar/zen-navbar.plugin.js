import DeviceDetection from 'src/helper/device-detection.helper';

export default class ZenNavbarPlugin extends window.PluginBaseClass {

    static options = {
        /**
         * Class to select the top-level links.
         */
        topLevelLinksSelector: '.main-navigation-link',

        showBarClass: 'js-show-bar',

        /**
         * Menu Scroller selector
         *
         * @type {String}
         */
        navScroller: '.main-navigation-scroller',

        /**
         * Scroll container selector
         *
         * @type {String}
         */
        scrollContainer: '.main-navigation-menu',

        /**
         * Dropdown selector
         *
         * @type {String}
         */
        dropdownSelector: '.dropdown-menu.js-dropdown',

        /**
         * Flyout selector
         *
         * @type {String}
         */
        flyoutSelector: '.dropdown-menu.js-flyout',
    };

    init() {
        this._navbarPlugin = window.PluginManager.getPluginInstanceFromElement(this.el, "Navbar");
        this._topLevelLinks = this.el.querySelectorAll(`${this.options.topLevelLinksSelector}`);

        this._registerEvents();
    }

    /**
     * Registers the necessary main event
     *
     * @private
     */
    _registerEvents() {
        this._topLevelLinks.forEach(el => {

            // Touch-Handling
            el.addEventListener('touchstart', () => {
                this._toggleNavbarClass(el, true);
            });

            // Touch-Move-Handling
            el.addEventListener('touchmove', this._onTouchMove.bind(this), {passive: true});

            // Keyboard-Focus Handling
            el.addEventListener('keydown', (event) => {
                const keys = ['Enter'];
                if (keys.includes(event.key)) {
                    this._toggleNavbarClass(el, true);
                }
            });

            el.addEventListener('show.bs.dropdown', event => {
                const dropdownElement = event.target.closest('.dropdown')?.querySelector(this.options.dropdownSelector);
                if (!dropdownElement) return;
                this._onDropdownShow(el, dropdownElement);
            });

            el.addEventListener('hide.bs.dropdown', () => {
                this._toggleNavbarClass(el, false);
            });
        });

        this._navbarPlugin.$emitter.subscribe('showDropdown', this._onShowDropdown.bind(this));
    }

    _onDropdownShow(triggerEl, dropdownEl) {
        // add left position if menu scroller is active
        if (this._hasMenuScroller()) {
            dropdownEl.style.left = `${triggerEl.offsetLeft - triggerEl.closest(this.options.scrollContainer).scrollLeft}px`;
        }
    }

    _toggleNavbarClass(topLevelLink, force = undefined) {
        topLevelLink.classList.toggle(this.options.showBarClass, force);
    }

    _onShowDropdown() {
        this._topLevelLinks.forEach(el => {
            el.blur();
        });
    }

    _onTouchMove() {
        this._navbarPlugin._closeAllDropdowns();
    }

    _hasMenuScroller() {
        return !!this.el.closest(this.options.navScroller);
    }
}
