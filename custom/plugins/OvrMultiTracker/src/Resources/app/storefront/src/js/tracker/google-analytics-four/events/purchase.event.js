import BasePurchaseEvent from "../../../event/base-purchase.event";

export default class PurchaseEvent extends BasePurchaseEvent {
    tracker = 'Google Analytics Four';

    track(summary) {
        let productData = summary.products.googleAnalyticsFour().products;

        gtag('event', 'purchase', {
            'send_to': 'gafour',
            'currency': summary.currency,
            'items': productData,
            'transaction_id': summary.transactionId,
            'shipping': summary.shipping,
            'value': summary.value,
            'tax': summary.tax,
            'coupon': summary.promotionCode,
            'discount': summary.promotionDiscount
        });
    }
}
