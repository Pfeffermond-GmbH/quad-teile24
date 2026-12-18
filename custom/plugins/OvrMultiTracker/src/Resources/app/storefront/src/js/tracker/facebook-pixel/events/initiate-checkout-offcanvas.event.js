import BaseBeginCheckoutOffcanvasEvent from "../../../event/base-begin-checkout-offcanvas.event";

export default class InitiateCheckoutOffcanvasEvent extends BaseBeginCheckoutOffcanvasEvent {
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