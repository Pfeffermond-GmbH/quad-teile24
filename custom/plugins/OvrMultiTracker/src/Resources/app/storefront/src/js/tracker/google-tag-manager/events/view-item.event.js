import BaseViewProductEvent from "../../../event/base-view-product.event";

export default class ViewItemEvent extends BaseViewProductEvent {
    tracker = 'Google Tag Manager';

    track(product) {
        let productData = product.googleAnalyticsFour();
        dataLayer.push({ecommerce: null});
        dataLayer.push({
            'event': 'view_item',
            'ecommerce': {
                'items': [productData]
            }
        });
    }
}
