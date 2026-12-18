import BaseBeginCheckoutCartEvent from "../../../event/base-begin-checkout-cart.event";

export default class BeginCheckoutCartEvent extends BaseBeginCheckoutCartEvent {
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
