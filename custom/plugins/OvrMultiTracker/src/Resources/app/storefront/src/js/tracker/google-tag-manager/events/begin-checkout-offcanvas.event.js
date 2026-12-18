import BaseBeginCheckoutOffcanvasEvent from "../../../event/base-begin-checkout-offcanvas.event";

export default class BeginCheckoutOffcanvasEvent extends BaseBeginCheckoutOffcanvasEvent {
    tracker = 'Google Tag Manager';

    track(summary) {
        let productData = summary.products.googleAnalyticsFour().products;
        dataLayer.push({ecommerce: null});
        dataLayer.push({
            'event': 'begin_checkout',
            'ecommerce': {
                'items': productData
            }
        });
    }
}
