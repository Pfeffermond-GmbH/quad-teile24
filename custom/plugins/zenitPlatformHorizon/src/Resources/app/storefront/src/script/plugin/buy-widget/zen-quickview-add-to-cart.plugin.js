/**
 * Minimal coordinator for the quickview buy widget form.
 *
 * The quickview form intentionally uses [data-zen-quickview-add-to-cart] instead of the native
 * [data-add-to-cart]. This lets the plugin be excluded from the checkout via the
 * body:not(.is-ctl-checkout) selector, preventing the offcanvas cart from opening on top of the
 * checkout confirm page — a side effect that occurs when AddToCart intercepts form submission there.
 *
 * All actual add-to-cart logic is delegated to the native Shopware AddToCart plugin via
 * initializePlugin(). When a PayPal Express button is present, [data-add-to-cart] is set on the
 * element first so SwagPayPal can locate the AddToCart instance via getPluginInstanceFromElement().
 */
export default class ZenQuickviewAddToCart extends window.PluginBaseClass {

    static options = {
        payPalExpressSelector: '[data-swag-paypal-express-button]',
    };

    init() {
        if (this.el.querySelector(this.options.payPalExpressSelector)) {
            this.el.setAttribute('data-add-to-cart', 'true');
        }

        window.PluginManager.initializePlugin('AddToCart', this.el);
    }
}