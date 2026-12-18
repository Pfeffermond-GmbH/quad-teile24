import Storage from 'src/helper/storage/storage.helper';

export default class ZenCollapseTopBarPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * ID of banner
         *
         */
        id: null,

        /**
         * ID of banner
         *
         */
        type: 'collapsible',

        /**
         * CSS selector for the toggler target
         *
         * @type {String}
         */
        collapseTarget: '#topBarCollapse',

        /**
         * Active Class
         *
         * @type {String}
         */
        activeClass: 'js-top-bar-open',

        /**
         * link text more
         *
         * @type {String}
         */
        showTopBarText: '',

        /**
         * cookie name for initial collapse state
         *
         * @type {String}
         */
        showTopBarCookieName: 'zen-collapse-topbar',

        /**
         * link text less
         *
         * @type {String}
         */
        hideTopBarText: '',

        /**
         * Class for preventing transition
         *
         * @type {String}
         */
        noTransitionClass: 'js-no-transition',
    };

    init() {
        const opts = this.options;

        this._collapseTarget = document.querySelector(opts.collapseTarget);
        this._tooltip = bootstrap.Tooltip.getInstance(this.el.parentNode);

        this._bsCollapseToggle = new bootstrap.Collapse(opts.collapseTarget, {
            toggle: false,
        });

        if (!this._bsCollapseToggle) return;

        this._checkVisibility();
        this._registerEvents();
    }

    _registerEvents() {
        const opts = this.options;
        const hideEvent = 'hide.bs.collapse';
        const showEvent = 'show.bs.collapse';
        const shownEvent = 'shown.bs.collapse';

        this._collapseTarget.addEventListener(hideEvent, () => {
            window.focusHandler?.resumeFocusState?.('collapse-top-bar');
            document.cookie = opts.showTopBarCookieName + '=hidden-' + opts.id + '; path=/';
            document.body.classList.remove(opts.activeClass);

            if (this._tooltip) {
                this._tooltip.setContent({ '.tooltip-inner': opts.showTopBarText });
            }

            this.el.setAttribute('aria-label', opts.showTopBarText);
        });

        this._collapseTarget.addEventListener(showEvent, () => {
            window.focusHandler?.saveFocusState?.('collapse-top-bar');
            document.cookie = opts.showTopBarCookieName + '=shown-' + opts.id + '; path=/';
            document.body.classList.add(opts.activeClass);

            if (this._tooltip) {
                this._tooltip.setContent({ '.tooltip-inner': opts.hideTopBarText });
            }

            this.el.setAttribute('aria-label', opts.hideTopBarText);
        });

        this._collapseTarget.addEventListener('keydown', (event) => {
            if (event.code === 'Escape' || event.keyCode === 27) {
                this._bsCollapseToggle.hide();
            }
        });
    }

    /**
     * reads Cookie and adds classes
     */
    _checkVisibility() {
        const opts = this.options;
        const zenCollapseTopBarCookie = this._getCookie(opts.showTopBarCookieName);

        if (zenCollapseTopBarCookie === 'shown-' + opts.id) {
            document.body.classList.add(opts.activeClass);

            if (this._tooltip) {
                this._tooltip.setContent({ '.tooltip-inner': opts.hideTopBarText });
            }
        } else if (zenCollapseTopBarCookie === 'hidden-' + opts.id) {
            document.body.classList.remove(opts.activeClass);

            if (this._tooltip) {
                this._tooltip.setContent({ '.tooltip-inner': opts.showTopBarText });
            }
        } else if (opts.type !== 'collapsible') {
            document.body.classList.remove(opts.activeClass);

            if (this._tooltip) {
                this._tooltip.setContent({ '.tooltip-inner': opts.showTopBarText });
            }
        } else if (opts.type === 'collapsible') {
            document.body.classList.add(opts.activeClass);

            if (this._tooltip) {
                this._tooltip.setContent({ '.tooltip-inner': opts.hideTopBarText });
            }
        }
    }

    _getCookie(name) {
        const value = `; ${document.cookie}`;
        const parts = value.split(`; ${name}=`);
        if (parts.length === 2) {
            return parts.pop().split(';').shift();
        }
        return null;
    }

    /**
     * Set the focus to the first focus-able element in top bar
     *
     * @private
     * @returns {void}
     */
    _focusFirstElement() {
        window.focusHandler?.setFocus?.(this._collapseTarget, { preventScroll: false, focusVisible: false });
    }
}
