import BaseEvent from "../../../../event/base.event";
import ProductHelper from "../../../../helper/product.helper";

export default class ViewHomeEvent extends BaseEvent {
    tracker = 'Bing Ads Remarketing';

    supports(controllerName, actionName) {
        return (controllerName === 'navigation' && actionName === 'home');
    }


    execute() {
        if (!this.active) {
            return;
        }
        let productCollection = ProductHelper.getProductsFromDom();
        if (productCollection.empty()) {
            return;
        }
        let data = productCollection.bingAds();
        window.uetq.push('event', '', {
            'ecomm_prodid': data.products,
            'ecomm_pagetype': 'home'
        });
    }
}