export default class ZenQuantityInputPackunitPlugin extends window.PluginBaseClass {

    static options = {
        /**
         * CSS selector for the input field
         *
         * @type {String}
         */
        inputSelector: '.js-quantity-selector',

        /**
         * CSS selector for the packaging unit
         *
         * @type {String}
         */
        packUnitSelector: '.input-group-text',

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
        const opts = this.options;

        this._input = this.el.querySelector(opts.inputSelector);

        if (!this._input) {
            return;
        }

        this._registerEvents();
    }

    _registerEvents() {
        const opts = this.options;

        if (opts.packUnit && opts.packUnitPlural) {
            this._input.addEventListener('change', this.updatePackUnit.bind(this));
        }
    }

    /**
     * Updates the packUnit according to
     * input value
     *
     * @private
     */
    updatePackUnit() {
        // @deprecated tag:v6.8.0 - Shopware implemented its own pack unit label logic in the
        // native QuantitySelectorPlugin (6.7.11.0+). When that native plugin handles the unit
        // label on this element, skip our fallback to avoid a redundant/conflicting update.
        // This is checked here (and not in init) because the native plugin is registered lazily
        // and is only guaranteed to be initialized by the time the quantity actually changes.
        // Note: zenSwVersionCompare() is intentionally not used so the exact same code can run in
        // the App context, where that Twig function is not available.
        if (this._isNativeUnitLabelActive()) {
            return;
        }

        const opts = this.options;
        const packUnitText = this.el.querySelector(opts.packUnitSelector);

        if (!packUnitText) return;

        if (this._input.value > 1) {
            packUnitText.innerText = opts.packUnitPlural;
        } else {
            packUnitText.innerText = opts.packUnit;
        }
    }

    /**
     * Checks whether Shopware's native QuantitySelectorPlugin handles the unit label
     * on this element. The `_updateUnitLabel()` method only exists since 6.7.11.0.
     *
     * @private
     * @returns {boolean}
     */
    _isNativeUnitLabelActive() {
        const native = window.PluginManager.getPluginInstanceFromElement(this.el, 'QuantitySelector');

        return !!native && typeof native._updateUnitLabel === 'function';
    }
}
