import BasePurchaseEvent from "../../../../event/base-purchase.event";

export default class PurchaseEvent extends BasePurchaseEvent {
    tracker = 'Google Ads Remarketing';

    track(summary) {
        gtag('event', 'purchase', {
            'send_to': 'ads',
            'value': summary.value,
            'items': summary.products.googleAds().products
        });
    }
}