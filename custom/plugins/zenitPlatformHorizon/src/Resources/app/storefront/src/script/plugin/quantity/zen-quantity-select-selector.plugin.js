export default class ZenQuantitySelectSelectorPlugin extends window.PluginBaseClass {

    static options = {
        ariaLiveUpdates: true,
        /**
         * The quantity select is used in different areas.
         * Depending on the use case, a different mode should be used.
         *
         * "live" - Will update the aria live immediately on every change. (default)
         * "onload" - Will update the aria live on first load. Used for auto submit forms.
         */
        ariaLiveUpdateMode: 'live',
        ariaLiveTextValueToken: '%quantity%',
        ariaLiveTextProductToken: '%product%',
        purchaseLimitUrl: null,

        /**
         * packUnit singular
         *
         * @type {String}
         */
        packUnit: '',

        /**
         * packUnit plural
         *
         * @type {String}
         */
        packUnitPlural: '',
    };

    init() {
        this._select = this.el.querySelector('select.js-quantity-selector');
        this._purchaseLimitFetched = false;

        if (!this._select) {
            return;
        }

        if (this.options.ariaLiveUpdates) {
            this._initAriaLiveUpdates();
        }

        this._registerEvents();
        this._registerLivePurchaseLimitEvents();
    }

    /**
     * @private
     */
    _initAriaLiveUpdates() {
        this.ariaLiveContainer = this.el.nextElementSibling;

        if (!this.ariaLiveContainer || !this.ariaLiveContainer.hasAttribute('aria-live')) {
            return;
        }

        this.ariaLiveText = this.ariaLiveContainer.dataset.ariaLiveText;
        this.ariaLiveProductName = this.ariaLiveContainer.dataset.ariaLiveProductName;

        if (this.options.ariaLiveUpdateMode === 'onload') {
            // Delay the aria live update so the screen reader has time to read out other updates first.
            // Sometimes the update isn't read out because of other information.
            window.setTimeout(this._updateAriaLive.bind(this), 1000);
        }
    }

    /**
     * register all needed events
     *
     * @private
     */
    _registerEvents() {
        this._select.addEventListener('change', () => {
            this._triggerChange();
        });
    }

    /**
     * trigger change event on select element
     *
     * @private
     */
    _triggerChange() {
        if (this.options.ariaLiveUpdateMode === 'live') {
            this._updateAriaLive();
        }
    }

    /**
     * Update the aria live element for the screen reader to read out quantity changes.
     *
     * @private
     */
    _updateAriaLive() {
        if (!this.options.ariaLiveUpdates || !this.ariaLiveText || !this.ariaLiveContainer) {
            return;
        }

        const quantityValue = this._select.value;
        let text = this.ariaLiveText.replace(this.options.ariaLiveTextValueToken, quantityValue);

        if (this.options.ariaLiveTextProductToken && this.ariaLiveProductName) {
            text = text.replace(this.options.ariaLiveTextProductToken, this.ariaLiveProductName);
        }

        this.ariaLiveContainer.innerHTML = text;
    }

    /**
     * Register one-time interaction listeners that trigger the live purchase limit fetch.
     * The fetch fires once on the first focus or button click, then listeners are removed.
     *
     * @private
     */
    _registerLivePurchaseLimitEvents() {
        const url = this.options.purchaseLimitUrl;

        if (!url) {
            return;
        }

        this._onFirstInteraction = this._fetchLivePurchaseLimit.bind(this, url);

        this._select.addEventListener('focus', this._onFirstInteraction);
    }

    /**
     * Remove the one-time interaction listeners for live purchase limit fetching.
     *
     * @private
     */
    _removeLivePurchaseLimitEvents() {
        this._select.removeEventListener('focus', this._onFirstInteraction);
    }

    /**
     * Fetch live purchase limits from the server and apply them to the select.
     * Fires only once – subsequent calls are no-ops. Falls back silently on failure.
     *
     * @param {string} url
     * @private
     */
    _fetchLivePurchaseLimit(url) {
        if (this._purchaseLimitFetched) {
            return;
        }

        this._purchaseLimitFetched = true;

        this._removeLivePurchaseLimitEvents();

        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then((response) => {
                if (!response.ok) {
                    return null;
                }

                return response.json();
            })
            .then((data) => {
                if (data) {
                    this._applyPurchaseLimit(data);
                }
            })
            .catch((error) => {
                console.warn('Unable to fetch live quantity limits, keeping rendered values.', error);
            });
    }

    /**
     * Apply fetched purchase limits to the select element.
     * Clamps the current value to the new constraints and dispatches events for the form to handle.
     *
     * @param {{ minPurchase: number, purchaseSteps: number, maxPurchase: number }} limits
     * @private
     */
    _applyPurchaseLimit(limits) {
        if (!this._select) {
            return;
        }

        const max = limits.maxPurchase;

        if (max <= 0) {
            this._disableControls();
            this._dispatchFormEvent('QuantitySelector/OutOfStock');
            return;
        }

        const min = limits.minPurchase;
        const step = limits.purchaseSteps;

        if (!step || step <= 0) {
            return;
        }

        const unit = this.options.packUnit;
        const unitPlural = this.options.packUnitPlural;
        this._select.innerHTML = '';

        for (let quantity = min; quantity <= max; quantity += step) {
            const option = document.createElement('option');
            option.value = quantity;
            let label = `${quantity}`;
            if (quantity === 1) {
                if (unit) {
                    label += ` ${unit}`;
                }
            } else {
                if (unitPlural) {
                    label += ` ${unitPlural}`;
                } else if (unit) {
                    label += ` ${unit}`;
                }
            }

            option.textContent = label;
            this._select.appendChild(option);
        }

        const currentValue = parseInt(this._select.value, 10) || min;
        const clampedValue = Math.min(Math.max(currentValue, min), max);
        const steppedValue = Math.floor((clampedValue - min) / step) * step + min;

        if (steppedValue !== currentValue) {
            this._select.value = steppedValue;
            this._triggerChange();
            this._dispatchFormEvent('QuantitySelector/StockAdjusted', { quantity: steppedValue });
        }
    }

    /**
     * Disable quantity selector controls when the product is no longer purchasable.
     *
     * @private
     */
    _disableControls() {
        this._select.disabled = true;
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
