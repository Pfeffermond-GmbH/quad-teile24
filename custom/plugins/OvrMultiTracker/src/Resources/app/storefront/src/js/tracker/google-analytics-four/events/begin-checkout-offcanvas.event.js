import BaseBeginCheckoutOffcanvasEvent from "../../../event/base-begin-checkout-offcanvas.event";

export default class BeginCheckoutOffcanvasEvent extends BaseBeginCheckoutOffcanvasEvent {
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
