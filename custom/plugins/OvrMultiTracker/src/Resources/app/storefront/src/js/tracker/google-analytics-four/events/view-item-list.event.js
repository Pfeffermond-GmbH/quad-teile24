import BaseViewCategoryEvent from "../../../event/base-view-category.event";

export default class ViewItemListEvent extends BaseViewCategoryEvent {
    tracker = 'Google Analytics Four';

    track(productCollection) {
        let productData = productCollection.googleAnalyticsFour();
        gtag('event', 'view_item_list', {
            'send_to': 'gafour',
            'items': productData.products,
            'item_list_name': productData.itemListName
        });
    }
}
