import FormSerializeUtil from 'src/utility/form/form-serialize.util';
import ButtonLoadingIndicator from 'src/utility/loading-indicator/button-loading-indicator.util';

/**
 * @deprecated tag:v6.8.0 - Exists solely for backwards compatibility with the
 * "zen-cart-offcanvas-prevent" theme setting. When active, it suppresses the offcanvas cart
 * and instead posts the add-to-cart request silently, showing inline success/failure feedback
 * on the buy button. Will be removed in the next major version together with the theme setting.
 * Use the native Shopware AddToCart plugin instead.
 */
export default class ZenAddToCartPreventOffcanvas extends window.PluginBaseClass {

    static options = {
        redirectSelector: '[name="redirectTo"]',
        redirectParamSelector: '[data-redirect-parameters="true"]',
        redirectTo: 'frontend.cart.offcanvas',
        stockAlertTemplateSelector: '.js-quantity-stock-adjusted-template',
        stockAlertClass: 'quantity-stock-adjusted-alert',
        stockAdjustedText: null,
        outOfStockText: null,
        buyButtonSelector: 'button[type="submit"].btn-buy',
        payPalExpressCheckoutSelector: '[data-swag-paypal-express-button]',
    };

    init() {
        // restore add-to-cart if PayPal express checkout is available
        if (this.el.querySelector(this.options.payPalExpressCheckoutSelector)) {
            this.el.setAttribute('data-add-to-cart', 'true');
            window.PluginManager.initializePlugin('AddToCart', this.el);

            return;
        }

        this._getForm();

        if (!this._form) {
            throw new Error(`No form found for the plugin: ${this.constructor.name}`);
        }

        this._prepareFormRedirect();

        this._registerEvents();

        this.buyButton = this._form.querySelector('.btn-buy');

        if (this.buyButton) {
            this.initialBuyButtonContent = this.buyButton.innerHTML;
            this.loader = new ButtonLoadingIndicator(this.buyButton);
        }
    }

    /**
     * prepares the redirect values
     * fallback redirect back to detail page is deactivated
     * offcanvas redirect is activated
     *
     * @private
     */
    _prepareFormRedirect() {
        try {
            const redirectInput = this._form.querySelector(this.options.redirectSelector);
            const redirectParamInput = this._form.querySelector(this.options.redirectParamSelector);

            redirectInput.value = this.options.redirectTo;
            redirectParamInput.disabled = true;
        } catch {
            // preparations are not needed if fields are not available
        }
    }

    /**
     * tries to get the closest form
     *
     * @returns {HTMLElement|boolean}
     * @private
     */
    _getForm() {
        if (this.el && this.el.nodeName === 'FORM') {
            this._form = this.el;
        } else {
            this._form = this.el.closest('form');
        }
    }

    _registerEvents() {
        this.el.addEventListener('submit', this._formSubmit.bind(this));
        this._form.addEventListener('QuantitySelector/StockAdjusted', this._handleStockAdjusted.bind(this));
        this._form.addEventListener('QuantitySelector/OutOfStock', this._handleOutOfStock.bind(this));
    }

    /**
     * On submitting the form the OffCanvas shall open, the product has to be posted
     * against the storefront api and after that the current cart template needs to
     * be fetched and shown inside the OffCanvas.
     *
     * If the "Open offcanvas after add to cart" setting is disabled, the product is
     * added silently and a success message is shown instead.
     *
     * @param {Event} event
     * @private
     */
    _formSubmit(event) {
        event.preventDefault();

        const requestUrl = this._form.getAttribute('action');
        const formData = FormSerializeUtil.serialize(this._form);

        this.$emitter.publish('beforeFormSubmit', formData);

        if (this._preventOffcanvas()) {
            if (this.loader) {
                this.loader.create();
            }

            fetch(requestUrl, {
                method: 'POST',
                body: formData,
            })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Add to cart failed');
                    }

                    this._updateCart();
                    this.$emitter.publish('addedToCartWithoutOffcanvas');
                })
                .catch(() => {
                    if (this.loader) {
                        this.loader.remove();
                    }
                    this._openOffCanvasCarts(requestUrl, formData);
                });

        } else {
            this._openOffCanvasCarts(requestUrl, formData);
        }
    }

    /**
     * check if offcanvas should be prevented when a product has been added to the cart
     *
     * @private
     */
    _preventOffcanvas() {
        return document.querySelector('[data-zen-off-canvas-prevent-on-add-to-cart]');
    }

    /**
     * Fetches the updated cart widget and compares it against the previous state.
     * Shows a success icon if the cart changed (product was added), otherwise a failure icon + alert
     *
     * @private
     */
    _updateCart() {
        if (this.loader) {
            this.loader.remove();
        }

        const instances = window.PluginManager.getPluginInstances('CartWidget');

        if (!instances?.length) {
            if (this.buyButton) {
                this._createFailureIcon();
            }
            return;
        }

        const cartWidget = instances[0];
        const previousHtml = cartWidget.el.innerHTML;

        const onFetch = (event) => {
            const content = event.detail?.content;
            cartWidget.$emitter.unsubscribe('fetch.ZenAddToCartPreventOffcanvas', onFetch);

            if (content && content.trim() !== previousHtml.trim()) {
                if (this.buyButton) {
                    this._createSuccessIcon();
                }
            } else {
                if (this.buyButton) {
                    this._createFailureIcon();
                }
                this._dispatchFormEvent('QuantitySelector/OutOfStock');
            }
        };

        cartWidget.$emitter.subscribe('fetch.ZenAddToCartPreventOffcanvas', onFetch);
        instances.forEach(instance => instance.fetch());
    }

    /**
     * creates the successIcon
     *
     * @private
     */
    _createSuccessIcon() {
        this.buyButton.innerHTML = "<span class='icon icon-checkmark'><svg xmlns=\"http://www.w3.org/2000/svg\" id=\"meteor-icon-kit__regular-checkmark\" viewBox=\"0 0 22 15\" fill=\"none\"><path fill-rule=\"evenodd\" clip-rule=\"evenodd\" d=\"M1.70711 6.2929C1.31658 5.90237 0.68342 5.90237 0.29289 6.2929C-0.097631 6.6834 -0.097631 7.3166 0.29289 7.7071L7.29289 14.7071C7.68342 15.0976 8.31658 15.0976 8.70711 14.7071L21.7071 1.70711C22.0976 1.31658 22.0976 0.68342 21.7071 0.29289C21.3166 -0.09763 20.6834 -0.09763 20.2929 0.29289L8 12.5858L1.70711 6.2929z\" fill=\"#758CA3\"/></svg></span>";

        setTimeout(() => {
            this._removeIcon()
        }, 1500);
    }

    /**
     * creates the failureIcon
     *
     * @private
     */
    _createFailureIcon() {
        this.buyButton.innerHTML = "<span class='icon icon-x'><svg xmlns=\"http://www.w3.org/2000/svg\" id=\"meteor-icon-kit__regular-times\" viewBox=\"0 0 18 18\" fill=\"none\"><path fill-rule=\"evenodd\" clip-rule=\"evenodd\" d=\"M7.5858 9L0.29289 1.70711C-0.09763 1.31658 -0.09763 0.68342 0.29289 0.29289C0.68342 -0.09763 1.31658 -0.09763 1.70711 0.29289L9 7.5858L16.2929 0.29289C16.6834 -0.09763 17.3166 -0.09763 17.7071 0.29289C18.0976 0.68342 18.0976 1.31658 17.7071 1.70711L10.4142 9L17.7071 16.2929C18.0976 16.6834 18.0976 17.3166 17.7071 17.7071C17.3166 18.0976 16.6834 18.0976 16.2929 17.7071L9 10.4142L1.70711 17.7071C1.31658 18.0976 0.68342 18.0976 0.29289 17.7071C-0.09763 17.3166 -0.09763 16.6834 0.29289 16.2929L7.5858 9z\" fill=\"#758CA3\"/></svg></span>";

        setTimeout(() => {
            this._removeIcon()
        }, 1500);
    }

    /**
     * removes the successIcon
     *
     * @private
     */
    _removeIcon() {
        this.buyButton.innerHTML = this.initialBuyButtonContent;
    }

    /**
     *
     * @param {string} requestUrl
     * @param {{}|FormData} formData
     * @private
     */
    _openOffCanvasCarts(requestUrl, formData) {
        const offCanvasCartInstances = window.PluginManager.getPluginInstances('OffCanvasCart');
        offCanvasCartInstances.forEach(instance => this._openOffCanvasCart(instance, requestUrl, formData));
    }

    /**
     *
     * @param {OffCanvasCartPlugin} instance
     * @param {string} requestUrl
     * @param {{}|FormData} formData
     * @private
     */
    _openOffCanvasCart(instance, requestUrl, formData) {
        instance.openOffCanvas(requestUrl, formData, () => {
            this.$emitter.publish('openOffCanvasCart');
        });
    }

    /**
     * Handle stock-adjusted event from the quantity selector.
     * Shows a warning alert informing the user their quantity was reduced.
     *
     * @param {CustomEvent} event
     * @private
     */
    _handleStockAdjusted(event) {
        let text = this.options.stockAdjustedText || '';
        text = text.replace('%quantity%', event.detail.quantity);
        this._showStockAlert(text);
    }

    /**
     * Handle out-of-stock event from the quantity selector.
     * Shows an alert and disables the buy button.
     *
     * @private
     */
    _handleOutOfStock() {
        this._showStockAlert(this.options.outOfStockText || '');

        const buyButton = this._form.querySelector(this.options.buyButtonSelector);
        if (buyButton) {
            buyButton.disabled = true;
        }
    }

    /**
     * Render a stock alert by cloning the template and filling in the text.
     *
     * @param {string} text
     * @private
     */
    _showStockAlert(text) {
        const template = this._form.querySelector(this.options.stockAlertTemplateSelector);

        if (!template) {
            return;
        }

        const existingAlert = template.parentElement.querySelector(`.${this.options.stockAlertClass}`);
        if (existingAlert) {
            existingAlert.remove();
        }

        const alert = template.content.firstElementChild.cloneNode(true);
        alert.classList.add(this.options.stockAlertClass);

        const textEl = alert.querySelector('.alert-content-container');
        if (textEl) {
            textEl.textContent = text;
        }

        template.insertAdjacentElement('afterend', alert);
    }

    /**
     * Dispatch a CustomEvent on the parent form so form-level plugins can react.
     *
     * @param {string} eventName
     * @param {Object} detail
     * @private
     */
    _dispatchFormEvent(eventName, detail = {}) {
        this.el.closest('form')?.dispatchEvent(new CustomEvent(eventName, { detail }));
    }
}