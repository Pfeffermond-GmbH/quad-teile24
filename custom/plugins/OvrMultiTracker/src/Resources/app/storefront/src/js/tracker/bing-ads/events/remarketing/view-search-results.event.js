import BaseViewSearchEvent from "../../../../event/base-view-search.event";

export default class ViewSearchResultsEvent extends BaseViewSearchEvent {
    tracker = 'Bing Ads Remarketing';

    track(summary) {
        let productCollection = summary.products;
        if (productCollection.empty()) {
            return;
        }
        let data = productCollection.bingAds();
        window.uetq.push('event', '', {
            'ecomm_prodid': data.products,
            'ecomm_pagetype': 'searchresults'
        });
    }
}