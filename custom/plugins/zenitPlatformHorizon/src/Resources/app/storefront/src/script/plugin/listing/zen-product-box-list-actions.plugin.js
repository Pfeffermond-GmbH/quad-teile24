import ViewportDetection from 'src/helper/viewport-detection.helper';

/**
 * Moves the overlay product actions of the list layout between the image wrapper
 * (regular card layout) and the aside column (horizontal list layout),
 * so the DOM order always matches the visual order.
 */
export default class ZenProductBoxListActionsPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * selector of the product actions rendered in the image wrapper
         */
        actionSelector: '.product-image-wrapper > .product-action',

        /**
         * selector of the aside column of the list layout
         */
        asideSelector: '.zen-product-info-aside',

        /**
         * viewports showing the horizontal list layout
         */
        listViewports: ['LG', 'XL', 'XXL']
    };

    init() {
        const opts = this.options;

        this._action = this.el.querySelector(opts.actionSelector);
        this._aside = this.el.querySelector(opts.asideSelector);

        if (!this._action || !this._aside) return;

        this._imageWrapper = this._action.parentElement;
        this._onViewportHasChanged = this._onViewportHasChanged.bind(this);

        this._onViewportHasChanged();
        this._registerEvents();
    }

    /**
     * @private
     */
    _registerEvents() {
        document.addEventListener('Viewport/hasChanged', this._onViewportHasChanged);
    }

    /**
     * @private
     */
    _onViewportHasChanged() {
        // product boxes are replaced by the listing and the variant switch
        if (!this.el.isConnected) {
            document.removeEventListener('Viewport/hasChanged', this._onViewportHasChanged);
            return;
        }

        const target = this.options.listViewports.includes(ViewportDetection.getCurrentViewport())
            ? this._aside
            : this._imageWrapper;

        if (this._action.parentElement !== target) {
            target.appendChild(this._action);
        }
    }
}
