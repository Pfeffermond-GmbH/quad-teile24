import BaseBeginCheckoutCartEvent from "../../../event/base-begin-checkout-cart.event";

export default class InitiateCheckoutCartEvent extends BaseBeginCheckoutCartEvent {
    tracker = 'Facebook Pixel';

    track(summary) {
        fbq('track', 'InitiateCheckout', {
            'currency': summary.currency,
            'value': summary.value,
            'content_ids': summary.products.facebookPixel().contentIds,
            'content_type': 'product',
            'contents': summary.products.facebookPixel().contents,
            'num_items': summary.numItems
        });
    }
}