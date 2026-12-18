import BaseRemoveFromCartEvent from "../../../event/base-remove-from-cart.event";

export default class RemoveFromCartExtensionEvent extends BaseRemoveFromCartEvent {
    tracker = 'Google Analytics Four';

    track(product) {
        let productData = product.googleAnalyticsFour();

        gtag('event', 'remove_from_cart', {
            'send_to': 'gafour',
            'items': [productData],
            'value': productData.price * productData.quantity,
            'currency': productData.currency
        });
    }

}

