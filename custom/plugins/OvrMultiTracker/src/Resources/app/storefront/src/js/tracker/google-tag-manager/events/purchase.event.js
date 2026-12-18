import BasePurchaseEvent from "../../../event/base-purchase.event";

export default class PurchaseEvent extends BasePurchaseEvent {
    tracker = 'Google Tag Manager';

    track(summary) {
        let productData = summary.products.googleAnalyticsFour().products;
        dataLayer.push({ecommerce: null});
        dataLayer.push({
            'event': 'purchase',
            'ecommerce': {
                'currency': summary.currency,
                'items': productData,
                'transaction_id': summary.transactionId,
                'shipping': summary.shipping,
                'value': summary.value,
                'tax': summary.tax,
                'coupon': summary.promotionCode,
                'discount': summary.promotionDiscount
            }
        });
    }
}
