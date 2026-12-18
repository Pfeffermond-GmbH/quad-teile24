import ElementLoadingIndicatorUtil from 'src/utility/loading-indicator/element-loading-indicator.util';

export default class ZenOffCanvasAddByNumber extends window.PluginBaseClass {

    static options = {
        formSelector: '.cart-add-product',
        redirectSelector: '[name="redirectTo"]',
        redirectTo: 'frontend.cart.offcanvas',
    };

    init() {
        this._getForm();

        if (!this._form) {
            throw new Error(`No form found for the plugin: ${this.constructor.name}`);
        }

        this.headerCartButton = document.querySelector('.header-cart-btn');
        this._registerEvents();
        this._prepareFormRedirect();
    }

    _registerEvents() {
        this.el.addEventListener('submit', this._formSubmit.bind(this));
    }


    _formSubmit(event) {
        event.preventDefault();

        const url = window.router['frontend.cart.offcanvas'];
        const form = event.target;
        const selector = this.options.formSelector;

        this.$emitter.publish('beforeFormSubmit');

        const offCanvasCartInstances = window.PluginManager.getPluginInstances('OffCanvasCart');
        offCanvasCartInstances.forEach(instance => {
            ElementLoadingIndicatorUtil.create(form.closest(selector));

            this._callback = () => {
                fetch(url, {
                    header: { 'X-Requested-With': 'XMLHttpRequest' },
                })
                    .then(response => response.text())
                    .then(response => {
                        instance._updateOffCanvasContent(response);
                        instance._registerEvents();
                    });
            };

            instance._fireRequest(form, selector, this._callback);
            this._updateCart();
        });
    }

    /**
     * updates the cart in the header menu
     *
     * @private
     */
    _updateCart() {
        fetch(window.router['frontend.checkout.info'], {
            header: { 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then(response => response.text())
            .then(response => {
                if (this.headerCartButton) {
                    this.headerCartButton.innerHTML = response;
                }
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
            redirectInput.value = this.options.redirectTo;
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
}