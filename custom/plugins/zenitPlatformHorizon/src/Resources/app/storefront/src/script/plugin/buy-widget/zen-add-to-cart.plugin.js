import FormSerializeUtil from 'src/utility/form/form-serialize.util';
import ButtonLoadingIndicator from 'src/utility/loading-indicator/button-loading-indicator.util';

export default class ZenAddToCart extends window.PluginBaseClass {

    static options = {
        redirectSelector: '[name="redirectTo"]',
        redirectParamSelector: '[data-redirect-parameters="true"]',
        redirectTo: 'frontend.cart.offcanvas',
        payPalExpressCheckoutSelector: '[data-swag-paypal-express-button]'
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

        this._registerEvents();
        this._prepareFormRedirect();

        if (this._preventOffcanvas()) {
            this.headerCartButton = document.querySelector('.header-cart-btn');
            this.buyButton = this._form.querySelector('.btn-buy');
            this.initialBuyButtonContent = this.buyButton.innerHTML;

            this.loader = new ButtonLoadingIndicator(
                this.buyButton
            );
        }
    }

    _registerEvents() {
        this.el.addEventListener('submit', this._formSubmit.bind(this));
    }

    _formSubmit(event) {
        event.preventDefault();

        const requestUrl = this._form.getAttribute('action');
        const formData = FormSerializeUtil.serialize(this._form);

        this.$emitter.publish('beforeFormSubmit');

        if (this._preventOffcanvas()) {
            this.loader.create();

            fetch(requestUrl.toLowerCase(), {
                method: 'POST',
                body: formData,
                header: { 'X-Requested-With': 'XMLHttpRequest' },
            })
                .then(response => response.text())
                .then(this._updateCart.bind(this));

        } else {
            this._openOffCanvasCarts(requestUrl, formData);
        }
    }

    /**
     * updates the cart
     *
     * @param {string} data
     * @private
     */
    _updateCart(data) {
        this.loader.remove();

        if (!data) {
            this._createFailureIcon();
            return;
        }

        fetch(window.router['frontend.checkout.info'], {
            header: { 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then(response => response.text())
            .then(response => {
                if (!this.headerCartButton) {
                    this._createFailureIcon();
                    return;
                }

                // we create a temporally create a div to compare the content before and after
                const temp = document.createElement('div');
                temp.innerHTML = response;

                if (this.headerCartButton.innerHTML.trim() === temp.innerHTML.trim()) {
                    this._createFailureIcon();
                    return;
                }

                this.headerCartButton.innerHTML = response;
                this._createSuccessIcon();
            });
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
        //loader may have to be recreated due to innerHTML change
        if (this.buyButton.hasAttribute('disabled')) {
            this.loader.create();
        } else {
            //only replace the content if button is not in loading state
            this.buyButton.innerHTML = this.initialBuyButtonContent;
        }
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
     * check if offcanvas should be prevented when a product has been added to the cart
     *
     * @private
     */
    _preventOffcanvas() {
        return this.cart = document.querySelector('[data-zen-off-canvas-prevent-on-add-to-cart]');
    }
}