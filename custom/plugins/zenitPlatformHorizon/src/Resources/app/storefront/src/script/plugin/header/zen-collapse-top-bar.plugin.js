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
        collapseTarget: '#top-bar-collapse',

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

        this._registerEvents();
        this._checkStorage();
    }

    _registerEvents() {
        const opts = this.options;
        const hideEvent = 'hide.bs.collapse';
        const showEvent = 'show.bs.collapse';
        const shownEvent = 'shown.bs.collapse';

        this._collapseTarget.addEventListener(hideEvent, () => {
            window.focusHandler?.resumeFocusState?.('collapse-top-bar');
            Storage.setItem('zenCollapseTopBar', 'hidden-' + opts.id);
            document.body.classList.remove(opts.activeClass);

            if (this._tooltip) {
                this._tooltip.setContent({ '.tooltip-inner': opts.showTopBarText });
            }

            this.el.setAttribute('aria-label', opts.showTopBarText);
        });

        this._collapseTarget.addEventListener(showEvent, () => {
            window.focusHandler?.saveFocusState?.('collapse-top-bar');
            Storage.setItem('zenCollapseTopBar', 'shown-' + opts.id);
            document.body.classList.add(opts.activeClass);

            if (this._tooltip) {
                this._tooltip.setContent({ '.tooltip-inner': opts.hideTopBarText });
            }

            this.el.setAttribute('aria-label', opts.hideTopBarText);
        });

        this._collapseTarget.addEventListener(shownEvent, () => {
            // do not set focus when shown initially from storage
            if (!this.isInitalShow) {
                this._focusFirstElement();
            }

            this.isInitalShow = false;
        });

        this._collapseTarget.addEventListener('keydown', (event) => {
            if (event.code === 'Escape' || event.keyCode === 27) {
                this._bsCollapseToggle.hide();
            }
        });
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

    /**
     * reads Cookie Storage
     */
    _checkStorage() {
        const opts = this.options;
        const zenCollapseTopBarStorage = Storage.getItem('zenCollapseTopBar');

        if (zenCollapseTopBarStorage === 'shown-' + opts.id) {
            this.isInitalShow = true;
            this._show();
            document.body.classList.add(opts.activeClass);

            if (this._tooltip) {
                this._tooltip.setContent({ '.tooltip-inner': opts.hideTopBarText });
            }
        } else if (zenCollapseTopBarStorage === 'hidden-' + opts.id) {
            this._hide();
            document.body.classList.remove(opts.activeClass);

            if (this._tooltip) {
                this._tooltip.setContent({ '.tooltip-inner': opts.showTopBarText });
            }
        } else if (opts.type !== 'collapsible') {
            this._hide();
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

    /**
     * prevent collapse transition
     */
    _show() {
        const opts = this.options;

        this._collapseTarget.classList.add(opts.noTransitionClass);
        this._bsCollapseToggle.show();
        void this._collapseTarget.offsetHeight; // force reflow
        this._collapseTarget.classList.remove(opts.noTransitionClass);
    }

    /**
     * prevent collapse transition
     */
    _hide() {
        const opts = this.options;

        this._collapseTarget.classList.add(opts.noTransitionClass);
        this._bsCollapseToggle.hide();
        void this._collapseTarget.offsetHeight; // force reflow
        this._collapseTarget.classList.remove(opts.noTransitionClass);
    }
}