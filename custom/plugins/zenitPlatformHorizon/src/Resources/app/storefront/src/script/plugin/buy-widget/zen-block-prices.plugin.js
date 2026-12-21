export default class ZenBlockPricesPlugin extends window.PluginBaseClass {

    static options = {
        parentContainerSelector: '.product-detail-buy, .quickview-minimal-product',
        quantitySelectSelector: '.product-detail-form-container .js-quantity-selector',
        blockPricesRowSelector: '.product-block-prices-row',
        blockPricesQuantitySelector: '.product-block-prices-quantity',
        activeClass: 'js-highlighted',
    };

    init() {
        const opts = this.options;

        const parentContainer = this.el.closest(opts.parentContainerSelector);
        this._quantitySelect = parentContainer?.querySelector(opts.quantitySelectSelector);
        this._blockPricesRows = this.el.querySelectorAll(opts.blockPricesRowSelector);

        if (!this._quantitySelect || this._blockPricesRows.length === 0) return;

        this._onChangeQuantity();
        this._registerEvents();
    }

    _registerEvents() {
        this._quantitySelect.addEventListener('change', this._onChangeQuantity.bind(this));
    }

    _onChangeQuantity() {
        const opts = this.options;
        const quantitySelectValue = parseFloat(this._quantitySelect.value);

        let activeRow = null;

        this._blockPricesRows.forEach((row) => {
            row.classList.remove(opts.activeClass);
        });

        this._blockPricesRows.forEach((row, index) => {
            const quantitySpan = row.querySelector(opts.blockPricesQuantitySelector);
            const priceQuantity = quantitySpan ? parseFloat(quantitySpan.textContent) : 0;
            const isLast = index === this._blockPricesRows.length - 1;

            if (!isLast && quantitySelectValue <= priceQuantity && !activeRow) {
                activeRow = row;
            }

            if (isLast && quantitySelectValue >= priceQuantity && !activeRow) {
                activeRow = row;
            }
        });

        if (activeRow) {
            activeRow.classList.add(opts.activeClass);
        }
    }
}
