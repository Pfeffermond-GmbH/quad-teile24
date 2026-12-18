import BaseViewProductEvent from "../../../../event/base-view-product.event";

export default class ViewItemEvent extends BaseViewProductEvent {
    tracker = 'Google Ads Remarketing';

    track(product) {
        gtag('event','view_item', {
            'send_to': 'ads',
            'value': product.value,
            'items': [product.googleAds()]
        });
    }
}