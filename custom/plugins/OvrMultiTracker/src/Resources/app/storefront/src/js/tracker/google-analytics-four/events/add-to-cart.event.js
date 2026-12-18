import BaseAddToCartEvent from "../../../event/base-add-to-cart.event";

export default class AddToCartEvent extends BaseAddToCartEvent {
    tracker = 'Google Analytics Four';

    track(product) {
        let productData = product.googleAnalyticsFour();

        gtag('event', 'add_to_cart', {
            'send_to': 'gafour',
            'items': [productData],
            'currency': product.currency,
            'value': product.value
        });
    }
}
