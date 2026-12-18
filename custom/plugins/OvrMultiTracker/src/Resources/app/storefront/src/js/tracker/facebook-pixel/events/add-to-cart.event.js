import BaseAddToCartEvent from "../../../event/base-add-to-cart.event";

export default class AddToCartEvent extends BaseAddToCartEvent {
    tracker = 'Facebook Pixel';

    track(product) {
        fbq('track', 'AddToCart', product.facebookPixel());
    }
}