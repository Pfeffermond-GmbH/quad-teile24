import BaseAddToCartEvent from "../../../../event/base-add-to-cart.event";

export default class AddToCartEvent extends BaseAddToCartEvent {
    tracker = 'Google Ads Remarketing';

    track(product){
        gtag('event', 'add_to_cart', {
            'send_to': 'ads',
            'value': product.value,
            'items': [product.googleAds()]
        });
    }
}