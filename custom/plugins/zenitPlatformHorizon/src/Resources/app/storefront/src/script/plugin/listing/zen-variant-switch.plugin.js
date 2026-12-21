export default class ZenVariantSwitchPlugin extends window.PluginBaseClass {
    static options = {
        url: '',
        productBoxSelector: '.product-box',
        tooltipSelector: '.tooltip',
        loaderClass: 'has-element-loader',
        layout: 'minimal',
        displayMode: 'cover',
        headlineLevel: 2,
        focusHandlerKey: 'zen-variant-switch',
        focusHandlerKeySuffix: ''
    };

    init() {
        this._ensureFormElement();
        this._registerEvents();
        this._resumeFocusState();
    }

    /**
     * ensures that the plugin element is a form
     *
     * @private
     */
    _ensureFormElement() {
        if (this.el.nodeName.toLowerCase() !== 'form') {
            throw new Error('This plugin can only be applied on a form element!');
        }
    }

    _registerEvents() {
        this.el.addEventListener('change', event => this._onChange(event));
    }

    /**
     * callback when the form has changed
     *
     * @param event
     * @private
     */
    _onChange(event) {
        const productBox = this.el.closest(this.options.productBoxSelector);
        if (!productBox) return;

        const switchedOptionId = this._getSwitchedOptionId(event.target);

        this.$emitter.publish('onChange');

        // go to detailpage (for e.g. '+4')
        if (switchedOptionId.includes('/')) {
            window.location.href = switchedOptionId;
            return;
        }

        this._saveFocusState(event.target);
        productBox.classList.add(this.options.loaderClass);
        this._setNewProductBox(productBox, switchedOptionId)
    }

    /**
     * returns the option id of the recently switched field
     *
     * @param field
     * @returns {*}
     * @private
     */
    _getSwitchedOptionId(field) {
        if (!ZenVariantSwitchPlugin._isFieldSerializable(field)) {
            return false;
        }

        return field.value;
    }

    /**
     * checks id the field is a value field
     * and therefore serializable
     *
     * @param field
     * @returns {boolean|*}
     *
     * @private
     */
    static _isFieldSerializable(field) {
        return !field.name || field.disabled || ['file', 'reset', 'submit', 'button'].indexOf(field.type) === -1;
    }

    _setNewProductBox(productBox, productId) {
        if (!productId) {
            productBox.classList.remove(this.options.loaderClass);
            return;
        }

        const params = new URLSearchParams({
            productId: productId,
            layout: this.options.layout,
            displayMode: this.options.displayMode,
            zenVariantSwitchFocusHandlerKeySuffix: this.options.focusHandlerKeySuffix
        });

        if (this.options.headlineLevel != null) {
            params.append(
                'zenVariantSwitchHeadlineLevel',
                this.options.headlineLevel
            );
        }

        const url = `${this.options.url}?${params.toString()}`;

        this.$emitter.publish('beforeVariantSwitch');

        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }})
            .then(response => {
                if (!response.ok) {
                    throw new Error(`Request failed with status ${response.status}`);
                }
                return response.text();
            })
            .then(html => {
                const wrapper = document.createElement('div');
                wrapper.innerHTML = html.trim();
                const newProductBox = wrapper.querySelector(this.options.productBoxSelector);

                if (!newProductBox) {
                    productBox.classList.remove(this.options.loaderClass);
                    return;
                }

                document.querySelectorAll(this.options.tooltipSelector).forEach(tooltip => tooltip.remove());
                productBox.replaceWith(newProductBox);

                newProductBox.classList.remove(this.options.loaderClass);

                window.PluginManager.initializePlugins(newProductBox);

                this.$emitter.publish('afterVariantSwitch');
            })
            .catch(() => {
                productBox.classList.remove(this.options.loaderClass);
            });
    }

    /**
     * @param {HTMLInputElement} inputElement
     * @private
     */
    _saveFocusState(inputElement) {
        const name = inputElement.name ? CSS.escape(inputElement.name) : null;
        const value = inputElement.value ? CSS.escape(inputElement.value) : null;

        const scope = CSS.escape(String(this.options.focusHandlerKeySuffix || ''));
        const key = `${this.options.focusHandlerKey}-${this.options.focusHandlerKeySuffix}`;

        const selector =
            `form[data-zen-variant-switch="true"][data-zen-variant-switch-scope="${scope}"] ` +
            `[name="${name}"][value="${value}"]`;

        window.focusHandler.saveFocusStatePersistent(key, selector);
    }

    /**
     * @private
     */
    _resumeFocusState() {
        window.focusHandler.resumeFocusStatePersistent(`${this.options.focusHandlerKey}-${this.options.focusHandlerKeySuffix}`);
    }
}
