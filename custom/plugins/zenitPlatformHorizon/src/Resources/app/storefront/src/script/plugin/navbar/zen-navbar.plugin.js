import { createPopper } from '@popperjs/core';
import DeviceDetection from 'src/helper/device-detection.helper';

export default class ZenNavbarPlugin extends window.PluginBaseClass {

    static options = {
        /**
         * Class to select the top-level links.
         */
        topLevelLinksSelector: '.main-navigation-link',

        showBarClass: 'js-show-bar',

        /**
         * Top-level dropdown selector.
         *
         * @type {String}
         */
        dropdownSelector: '.dropdown-menu.js-dropdown',

        /**
         * Subnavigation item selector (each level of the dropdown navigation).
         *
         * @type {String}
         */
        subItemSelector: '.navigation-dropdown-item',

        /**
         * Direct child submenu of a subnavigation item.
         *
         * @type {String}
         */
        subMenuSelector: ':scope > .dropdown-menu',

        /**
         * Direct child trigger link/div of a subnavigation item.
         *
         * @type {String}
         */
        subItemLinkSelector: ':scope > .navigation-dropdown-link',

        /**
         * Class toggled on a subnavigation item to reveal its submenu on touch devices,
         * which have no reliable :hover state to rely on (unlike iOS Safari's touch-to-hover
         * behaviour, which reveals :hover-driven submenus without any JS).
         *
         * @type {String}
         */
        touchOpenClass: 'is-touch-open',

        /**
         * Popper placement of the top-level dropdown / the nested submenus.
         *
         * @type {String}
         */
        dropdownPlacement: 'bottom-start',
        subMenuPlacement: 'right-start',

        /**
         * Viewport padding kept free by the collision modifiers (px).
         *
         * @type {Number}
         */
        popperPadding: 8,
    };

    init() {
        this._navbarPlugin = window.PluginManager.getPluginInstanceFromElement(this.el, "Navbar");
        this._topLevelLinks = this.el.querySelectorAll(`${this.options.topLevelLinksSelector}`);

        // element (menu) -> popper instance
        this._poppers = new WeakMap();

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

            // position the top-level dropdown once it is actually visible,
            // so Popper can measure it (on `show` it is still display:none).
            el.addEventListener('shown.bs.dropdown', event => {
                const dropdownElement = event.target.closest('.dropdown')?.querySelector(this.options.dropdownSelector);
                if (!dropdownElement) return;
                this._onDropdownShow(el, dropdownElement);
            });

            el.addEventListener('hide.bs.dropdown', event => {
                this._toggleNavbarClass(el, false);
                const dropdownElement = event.target.closest('.dropdown')?.querySelector(this.options.dropdownSelector);
                if (dropdownElement) this._onDropdownHide(dropdownElement);
            });
        });

        this._navbarPlugin.$emitter.subscribe('showDropdown.CoreNavbarPlugin', this._onShowDropdown.bind(this));
    }

    /**
     * Top-level dropdown opened: position it via Popper and wire up nested submenus.
     *
     * @private
     */
    _onDropdownShow(triggerEl, dropdownEl) {
        this._createPopper(triggerEl, dropdownEl, {
            placement: this.options.dropdownPlacement,
            strategy: 'fixed',
            modifiers: [
                { name: 'computeStyles', options: { gpuAcceleration: false } },
                // always open downwards; only shift horizontally
                { name: 'flip', enabled: false },
                // the nav-scroller clips via overflow-x: auto, but .dropdown-menu
                // escapes it via a CSS containing-block trick (_nav-scroller.scss). Popper's
                // default boundary doesn't know that, so point it at document.body instead.
                { name: 'preventOverflow', options: { padding: this.options.popperPadding, boundary: document.body } },
            ],
        });

        this._bindSubMenus(dropdownEl);
    }

    /**
     * Top-level dropdown is closing: tear down all Popper instances of this branch.
     *
     * @private
     */
    _onDropdownHide(dropdownEl) {
        this._unbindSubMenus(dropdownEl);
        this._destroyPopper(dropdownEl);
    }

    /**
     * Wires up Popper for every subnavigation item so its submenu gets a collision-aware
     * position while open. Visibility stays CSS-driven (`:hover`/`:focus-within`); touch
     * devices additionally get `_bindTouchToggle`, since they have no `:hover` state.
     *
     * `flipVariations: false` keeps the top aligned, only flips left/right. `boundary:
     * document.body` matches the nav-scroller's CSS escape hatch (see `_onDropdownShow`)
     * instead of Popper's default, which would treat the scroller's overflow as a hard limit.
     *
     * @private
     */
    _bindSubMenus(dropdownEl) {
        const items = dropdownEl.querySelectorAll(this.options.subItemSelector);

        items.forEach(item => {
            const subMenu = item.querySelector(this.options.subMenuSelector);
            if (!subMenu) return;

            item._corePopperEnter = () => this._createPopper(item, subMenu, {
                placement: this.options.subMenuPlacement,
                strategy: 'fixed',
                modifiers: [
                    { name: 'computeStyles', options: { gpuAcceleration: false } },
                    { name: 'flip', options: { flipVariations: false, boundary: document.body } },
                    { name: 'preventOverflow', options: { padding: 0, boundary: document.body } },
                ],
            });
            item._corePopperLeave = () => this._destroyPopper(subMenu);

            item.addEventListener('mouseenter', item._corePopperEnter);
            item.addEventListener('focusin', item._corePopperEnter);
            item.addEventListener('mouseleave', item._corePopperLeave);
            item.addEventListener('focusout', item._corePopperLeave);

            if (DeviceDetection.isTouchDevice()) {
                this._bindTouchToggle(item, subMenu);
            }
        });
    }

    /**
     * Touch devices have no `:hover`, so this mirrors iOS Safari's own tap-to-hover quirk
     * explicitly (other touch browsers just follow the link immediately): first tap opens
     * the submenu; a second tap on an already-open `<a>` link navigates. Link-less folder
     * items just toggle open/closed.
     *
     * @private
     */
    _bindTouchToggle(item, subMenu) {
        const link = item.querySelector(this.options.subItemLinkSelector);
        if (!link) return;

        item._touchClickHandler = (event) => {
            if (!item.classList.contains(this.options.touchOpenClass)) {
                event.preventDefault();
                event.stopPropagation();
                this._closeTouchSiblings(item);
                this._openTouch(item);
            } else if (link.tagName !== 'A') {
                event.preventDefault();
                event.stopPropagation();
                this._closeTouch(item, subMenu);
            }
            // already-open <a> links: let the click go through and navigate
        };

        link.addEventListener('click', item._touchClickHandler);
    }

    /**
     * Closes any touch-opened sibling items at the same nesting level, so only one branch of
     * the flyout is expanded at a time - matching the existing :hover behaviour.
     *
     * @private
     */
    _closeTouchSiblings(item) {
        const siblings = item.parentElement.querySelectorAll(`:scope > ${this.options.subItemSelector}.${this.options.touchOpenClass}`);

        siblings.forEach(sibling => {
            if (sibling === item) return;
            this._closeTouch(sibling, sibling.querySelector(this.options.subMenuSelector));
        });
    }

    _openTouch(item) {
        item.classList.add(this.options.touchOpenClass);
        if (item._corePopperEnter) item._corePopperEnter();
    }

    _closeTouch(item, subMenu) {
        item.classList.remove(this.options.touchOpenClass);
        if (subMenu) this._destroyPopper(subMenu);
    }

    /**
     * Removes the submenu intent handlers and destroys any remaining instances.
     *
     * @private
     */
    _unbindSubMenus(dropdownEl) {
        const items = dropdownEl.querySelectorAll(this.options.subItemSelector);

        items.forEach(item => {
            if (item._corePopperEnter) {
                item.removeEventListener('mouseenter', item._corePopperEnter);
                item.removeEventListener('focusin', item._corePopperEnter);
                delete item._corePopperEnter;
            }
            if (item._corePopperLeave) {
                item.removeEventListener('mouseleave', item._corePopperLeave);
                item.removeEventListener('focusout', item._corePopperLeave);
                delete item._corePopperLeave;
            }

            if (item._touchClickHandler) {
                const link = item.querySelector(this.options.subItemLinkSelector);
                if (link) link.removeEventListener('click', item._touchClickHandler);
                delete item._touchClickHandler;
            }

            item.classList.remove(this.options.touchOpenClass);

            const subMenu = item.querySelector(this.options.subMenuSelector);
            if (subMenu) this._destroyPopper(subMenu);
        });
    }

    /**
     * Creates (or recreates) a Popper instance for a menu element and positions it
     * synchronously before the first paint.
     *
     * @private
     */
    _createPopper(referenceEl, menuEl, options) {
        this._destroyPopper(menuEl);

        const instance = createPopper(referenceEl, menuEl, options);
        instance.forceUpdate();
        this._poppers.set(menuEl, instance);

        return instance;
    }

    /**
     * Destroys a menu's Popper instance and resets the inline styles Popper left behind.
     *
     * @private
     */
    _destroyPopper(menuEl) {
        const instance = this._poppers.get(menuEl);
        if (!instance) return;

        instance.destroy();
        this._poppers.delete(menuEl);

        // Popper v2 does not clean up its own inline styles on destroy.
        menuEl.style.position = '';
        menuEl.style.top = '';
        menuEl.style.left = '';
        menuEl.style.right = '';
        menuEl.style.bottom = '';
        menuEl.removeAttribute('data-popper-placement');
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
        if (typeof this._navbarPlugin._closeAllDropdowns === 'function') {
            this._navbarPlugin._closeAllDropdowns();
        }
    }
}
