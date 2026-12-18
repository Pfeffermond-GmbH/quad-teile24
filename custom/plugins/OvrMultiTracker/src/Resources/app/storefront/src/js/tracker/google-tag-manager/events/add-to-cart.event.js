import BaseAddToCartEvent from "../../../event/base-add-to-cart.event";

export default class AddToCartEvent extends BaseAddToCartEvent {
    tracker = 'Google Tag Manager';

    track(product) {
        let productData = product.googleAnalyticsFour();
        dataLayer.push({ecommerce: null});
        dataLayer.push({
            'event': 'add_to_cart',
            'ecommerce': {
                'items': [productData]
            }
        });
    }
}
