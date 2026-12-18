import BaseViewCategoryEvent from "../../../event/base-view-category.event";

export default class ViewItemListEvent extends BaseViewCategoryEvent {
    tracker = 'Google Tag Manager';

    track(productCollection) {
        let productData = productCollection.googleAnalyticsFour();
        dataLayer.push({ecommerce: null});
        dataLayer.push({
            'event': 'view_item_list',
            'ecommerce': {
                'items': productData.products
            }
        });
    }
}
