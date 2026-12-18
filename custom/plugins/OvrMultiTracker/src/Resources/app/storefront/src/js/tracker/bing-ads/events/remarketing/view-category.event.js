import BaseViewCategoryEvent from "../../../../event/base-view-category.event";

export default class ViewCategoryEvent extends BaseViewCategoryEvent {
    tracker = 'Bing Ads Remarketing';

    track(productCollection) {
        if (productCollection.empty()) {
            return;
        }
        window.uetq.push('event', '', {
            'ecomm_prodid': productCollection.bingAds().products,
            'ecomm_pagetype': 'category'
        });
    }
}