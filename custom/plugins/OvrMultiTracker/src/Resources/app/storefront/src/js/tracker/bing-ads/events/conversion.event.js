import BasePurchaseEvent from "../../../event/base-purchase.event";

export default class ConversionEvent extends BasePurchaseEvent {
    tracker = 'Bing Ads';

    track(summary) {
        window.uetq.push('event', 'purchase', {
            'event_category': 'ecommerce',
            'event_label': 'purchase',
            'event_value': summary.value,
            'revenue_value': summary.value,
            'currency': summary.currency
        });
    }
}