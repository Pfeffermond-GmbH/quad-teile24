import BasePurchaseEvent from "../../../event/base-purchase.event";

export default class PurchaseEvent extends BasePurchaseEvent {
    tracker = 'Facebook Pixel';

    track(summary) {
        fbq('track', 'Purchase', {
            'currency': summary.currency,
            'value': summary.value,
            'content_ids': summary.products.facebookPixel().contentIds,
            'content_type': 'product',
            'contents': summary.products.facebookPixel().contents,
            'num_items': summary.numItems
        });
    }
}