import BaseAddToWishlistEvent from "../../../event/base-add-to-wishlist.event";

export default class AddToWishlistEvent extends BaseAddToWishlistEvent {
    tracker = 'Google Analytics Four';

    track(product) {
        let productData = product.googleAnalyticsFour();

        gtag('event', 'add_to_wishlist', {
            'send_to': 'gafour',
            'items': [productData],
            'currency': product.currency,
            'value': product.value
        });
    }
}