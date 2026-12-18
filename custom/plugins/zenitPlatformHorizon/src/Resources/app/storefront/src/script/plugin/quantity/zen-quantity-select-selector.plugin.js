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
    };

    init() {
        this._select = this.el.querySelector('select.js-quantity-selector');

        if (this.options.ariaLiveUpdates) {
            this._initAriaLiveUpdates();
        }

        this._registerEvents();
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
     * trigger change event on input element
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
}
