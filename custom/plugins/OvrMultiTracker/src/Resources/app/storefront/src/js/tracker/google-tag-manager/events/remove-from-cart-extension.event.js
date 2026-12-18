import BaseRemoveFromCartEvent from "../../../event/base-remove-from-cart.event";

export default class RemoveFromCartExtensionEvent extends BaseRemoveFromCartEvent {
    tracker = 'Google Tag Manager';

    track(product) {
        let productData = product.googleAnalyticsFour();
        dataLayer.push({ecommerce: null});
        dataLayer.push({
            'event': 'remove_from_cart',
            'ecommerce': {
                'items': [productData]
            }
        });
    }

}

