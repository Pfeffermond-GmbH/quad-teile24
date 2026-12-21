import Storage from 'src/helper/storage/storage.helper';

export default class ZenHeaderWishlistWidgetPlugin extends window.PluginBaseClass {

    static options = {
        wishlistWidgetSelector: '#wishlist-basket',
    };

    init() {
        const opts = this.options;

        this.wishlistWidget = document.querySelector(opts.wishlistWidgetSelector);
        if (!this.wishlistWidget) return;

        this.wishlistWidgetPlugin = window.PluginManager.getPluginInstanceFromElement(
            this.wishlistWidget,
            'WishlistWidget'
        );

        if (!this.wishlistWidgetPlugin) {
            return;
        }

        this._updateCounter();
        this._registerEvents();
    }

    _registerEvents() {
        this.wishlistWidgetPlugin.$emitter.subscribe('Wishlist/onProductsLoaded.ZenHeaderWishlistWidgetPlugin', () => {
            this._updateCounter();
        });

        this.wishlistWidgetPlugin.$emitter.subscribe('Wishlist/onProductAdded.ZenHeaderWishlistWidgetPlugin', () => {
            this._updateCounter();
        });

        this.wishlistWidgetPlugin.$emitter.subscribe('Wishlist/onProductRemoved.ZenHeaderWishlistWidgetPlugin', () => {
            this._updateCounter();
        });
    }

    _updateCounter() {
        this.el.innerHTML = this.wishlistWidget.innerHTML;
    }
}