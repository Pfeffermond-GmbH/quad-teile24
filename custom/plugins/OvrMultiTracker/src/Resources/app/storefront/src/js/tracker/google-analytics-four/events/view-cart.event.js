import BaseViewCartEvent from "../../../event/base-view-cart.event";

export default class ViewCartEvent extends BaseViewCartEvent {
    tracker = 'Google Analytics Four';

    track(summary) {
        let productData = summary.products.googleAnalyticsFour().products;

        gtag('event', 'view_cart', {
            'send_to': 'gafour',
            'items': productData,
            'value': summary.value,
            'currency': summary.currency
        });
    }
}
