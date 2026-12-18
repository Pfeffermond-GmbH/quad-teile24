import BaseAddToCartEvent from "../../../../event/base-add-to-cart.event";

export default class AddToCartEvent extends BaseAddToCartEvent {
    tracker = 'Bing Ads Remarketing';
    track(product) {
        window.uetq.push('event', '', {
            'ecomm_prodid': product.number,
            'ecomm_pagetype': 'cart'
        });
    }
}