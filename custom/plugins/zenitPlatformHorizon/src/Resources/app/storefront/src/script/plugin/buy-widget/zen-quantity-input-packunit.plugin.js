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
        const opts = this.options;
        const packUnitText = this.el.querySelector(opts.packUnitSelector);

        if (!packUnitText) return;

        if (this._input.value > 1) {
            packUnitText.innerText = opts.packUnitPlural;
        } else {
            packUnitText.innerText = opts.packUnit;
        }
    }
}
