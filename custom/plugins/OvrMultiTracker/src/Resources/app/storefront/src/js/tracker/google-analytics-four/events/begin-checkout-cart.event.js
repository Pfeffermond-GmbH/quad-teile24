import BaseBeginCheckoutCartEvent from "../../../event/base-begin-checkout-cart.event";

export default class BeginCheckoutCartEvent extends BaseBeginCheckoutCartEvent {
    tracker = 'Google Analytics Four';

    track(summary) {
        let productData = summary.products.googleAnalyticsFour().products;

        gtag('event', 'begin_checkout', {
            'send_to': 'gafour',
            'items': productData,
            'value': summary.value,
            'currency': summary.currency
        });
    }
}
