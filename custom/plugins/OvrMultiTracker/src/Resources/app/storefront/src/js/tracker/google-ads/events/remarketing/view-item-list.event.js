import BaseViewCategoryEvent from "../../../../event/base-view-category.event";

export default class ViewItemListEvent extends BaseViewCategoryEvent {
    tracker = 'Google Ads Remarketing';

    track(productCollection) {
        gtag('event', 'view_item_list', {
            'send_to': 'ads',
            'items': productCollection.googleAds().products,
        });
    }
}