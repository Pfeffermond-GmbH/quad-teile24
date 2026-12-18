import BasePurchaseEvent from "../../../../event/base-purchase.event";

export default class PurchaseEvent extends BasePurchaseEvent {
    tracker = 'Bing Ads Remarketing';

    track(summary) {
        window.uetq.push('event', '', {
            'ecomm_prodid': summary.products.bingAds().products,
            'ecomm_pagetype': 'purchase',
            'revenue_value': summary.value,
            'currency': summary.currency
        });
    }
}