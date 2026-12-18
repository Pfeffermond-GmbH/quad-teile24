import BaseViewProductEvent from "../../../../event/base-view-product.event";

export default class ViewProductEvent extends BaseViewProductEvent {
    tracker = 'Bing Ads Remarketing';

    track(product) {
        let productData = product.bingAds();
        window.uetq.push('event', '', {
            'ecomm_prodid': productData,
            'ecomm_pagetype': 'product'
        });
    }
}
