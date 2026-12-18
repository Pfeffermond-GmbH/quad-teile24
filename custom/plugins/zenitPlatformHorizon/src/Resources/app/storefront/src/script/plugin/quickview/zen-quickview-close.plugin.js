export default class CoreQuickviewClosePlugin extends window.PluginBaseClass {

    static options = {
        offcanvasCartButtonSelector: '[data-off-canvas-cart]',
        offcanvasCartSelector: '.cart-offcanvas',
        offcanvasCookieSelector: '.offcanvas-cookie',
        quickviewModalSelector: '.quickview-modal'
    };

    /**
     * Plugin initializer
     *
     * @returns {void}
     */
    init() {
        const opts = this.options;
        const offcanvasCartButton = document.querySelector(opts.offcanvasCartButtonSelector);

        if (offcanvasCartButton) {
            this._offcanvasCartPlugin = window.PluginManager.getPluginInstanceFromElement(offcanvasCartButton, 'OffCanvasCart');
        }

        this._registerEvents();
    }

    /**
     * register all needed events
     *
     * @private
     */
    _registerEvents() {
        if (this._offcanvasCartPlugin) {
            this._offcanvasCartPlugin.$emitter.subscribe('offCanvasOpened', this._onOffCanvasOpened.bind(this, 'cart'));
        }

        // requestConsent when wishlist is used without accepted cookie
        document.$emitter.subscribe('CookieConfiguration/requestConsent', this._onOffCanvasOpened.bind(this, 'wishlist'));
    }

    _onOffCanvasOpened(initiator) {
        const opts = this.options;

        if (initiator === 'cart')  {
            this._offcanvasCartPlugin.$emitter.unsubscribe('offCanvasOpened');
        }

        this._quickviewModal = document.querySelector(opts.quickviewModalSelector);
        if (!this._quickviewModal) return;

        const bsModal = bootstrap.Modal.getInstance(this._quickviewModal);

        // we need to add the focus after closing manually due to bsModal.hide()
        this._quickviewModal.addEventListener('hidden.bs.modal', () => {
            if (initiator === 'cart')  {
                const offcanvasCart = document.querySelector(opts.offcanvasCartSelector)

                if (offcanvasCart) {
                    offcanvasCart.focus();
                }
            } else {
                const offcanvasCookieConfiguration = document.querySelector(opts.offcanvasCookieSelector);
                if (offcanvasCookieConfiguration) {
                    offcanvasCookieConfiguration.focus();
                }
            }
        }, { once: true });

        bsModal.hide();
    }
}