import BaseAddToWishlistEvent from "../../../event/base-add-to-wishlist.event";

export default class AddToWishlistEvent extends BaseAddToWishlistEvent {
    tracker = 'Facebook Pixel';

    track(product) {
        fbq('track', 'AddToWishlist', product.facebookPixel());

    }
}