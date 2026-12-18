export default class ZenFloatingLabelsPlugin extends window.PluginBaseClass {

    static options = {

        allowedTypes: ["date", "datetime-local", "email", "month", "number", "password", "search", "tel", "text", "time", "url", "week"],

        /**
         * label selector
         */
        labelSelector: 'label',

        /**
         *  class
         */
        floatingLabelsClass: 'js-label-floating',

        /**
         *  class
         */
        preventFloatingLabelsClass: 'js-label-floating-prevent',

        /**
         * active class
         */
        floatingClass: 'js-floated',

        /**
         * hover class
         */
        hoverClass: 'js-hover',

        /**
         * hover class
         */
        focusClass: 'js-focus',

        /**
         * early exists list
         */
        exitSelectors: '.swag-customized-products, .basic-captcha, .confirm-payment-shipping'
    };

    init() {
        const opts = this.options;

        // early exits
        if (this.el.closest(opts.exitSelectors)) {
            this.el.classList.add(opts.preventFloatingLabelsClass);
            return;
        }

        // early exit, if label is not available
        this._label = this.el.querySelector(opts.labelSelector);
        if (!this._label) {
            this.el.classList.add(opts.preventFloatingLabelsClass);
            return;
        }

        // early exit if label is not visible
        const style = window.getComputedStyle(this._label);
        if (style.display === 'none' || style.visibility === 'hidden' || style.opacity === '0') {
            this.el.classList.add(opts.preventFloatingLabelsClass);
            return;
        }

        if (this._label.getAttribute('for')) {
            const selector = '#' + CSS.escape(this._label.getAttribute('for').replace(/^#/g, '')); // ... some for-attributes contain already '#'
            this._element = this.el.querySelector(selector);
        } else {
            this._element = this._label.nextElementSibling;
        }

        // early exits
        if (!this._label || !this._element) {
            this.el.classList.add(opts.preventFloatingLabelsClass);
            return;
        }

        if (this._element.nodeName !== 'INPUT' && this._element.nodeName !== 'SELECT' && this._element.nodeName !== 'TEXTAREA') {
            this.el.classList.add(opts.preventFloatingLabelsClass);
            return;
        }

        if (this._element.nodeName === 'INPUT' && !opts.allowedTypes.includes(this._element.type)) {
            this.el.classList.add(opts.preventFloatingLabelsClass)
            return;
        }

        this.el.classList.add(opts.floatingLabelsClass);

        this._checkVal();
        this._registerEvents();
    }

    _registerEvents() {
        this._element.addEventListener('input', this._onInput.bind(this));
        this._element.addEventListener('blur', this._onBlur.bind(this));
        this._element.addEventListener('focus', this._onFocus.bind(this));
    }

    _onInput() {
        this.el.classList.add(this.options.floatingClass);
    }

    _onFocus(event) {
        this.el.classList.add(this.options.floatingClass);
        this.el.classList.add(this.options.focusClass);

        // addition focus event due to ie 11 bug which does not register input event on select elements
        if (event.target.nodeName === 'SELECT') {
            this.el.classList.add(this.options.floatingClass);
        }
    }

    _onBlur(event) {
        const opts = this.options,
            valLength = event.target.value.length;
        this.el.classList.remove(opts.focusClass);

        if (!valLength > 0) {
            this.el.classList.remove(opts.floatingClass);
        }
    }

    /**
     * helper method to handle payments which have mostly
     * iframes with input fields in it, so we should not overlay them
     * @private
     */
    _handlePayments() {
        const opts = this.options;

        this.el.classList.add(opts.floatingClass, opts.floatingLabelsClass);
    }

    /**
     * helper method to check if elements have values
     * because of pre-filled forms
     * @private
     */
    _checkVal() {
        const opts = this.options;
        let valLength;

        if (this._element.nodeName === 'SELECT') {
            valLength = this._getAllSelectedValues().length;
        } else {
            valLength = this._element.value.length;
        }

        if (valLength > 0) {
            this.el.classList.add(opts.floatingClass);
        }
    }

    /**
     * Returns all values from select fields
     * because of selected placeholder options
     * @returns {array}
     * @private
     */
    _getAllSelectedValues() {
        return Array.from(this._element.options).filter(
            function (option) {
                return option.selected && !option.hasAttribute('disabled');
            }
        ).map(function (option) {
            return option.value;
        });
    }
}
