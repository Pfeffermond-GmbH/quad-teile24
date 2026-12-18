import BaseViewProductEvent from "../../../event/base-view-product.event";

export default class ViewItemEvent extends BaseViewProductEvent {
    tracker = 'Google Analytics Four';

    track(product) {
        let productData = product.googleAnalyticsFour();
        gtag('event', 'view_item', {
            'send_to': 'gafour',
            'items': [productData],
            'currency': productData.currency,
            'value': productData.price
        });
    }
}
