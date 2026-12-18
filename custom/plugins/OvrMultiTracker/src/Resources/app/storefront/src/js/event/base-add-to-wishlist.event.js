import ProductHelper from "../helper/product.helper";
import BaseEvent from "./base.event";
import DomAccessHelper from 'src/helper/dom-access.helper';

export default class BaseAddToWishlistEvent extends BaseEvent {
    supports() {
        // check if wishlist is enabled
        let pluginList = window.PluginManager.getPluginList();
        return pluginList.hasOwnProperty('WishlistStorage');
    }

    getPluginName() {
        return 'WishlistStorage';
    }

    getEvents() {
        return {
            'Wishlist/onProductAdded': this.onProductAdded.bind(this)
        };
    }

    onProductAdded(event){
        if (!this.active) {
            return;
        }

        let product;
        let detailPageBuyForm = DomAccessHelper.querySelector(document, '#productDetailPageBuyProductForm', false);
        if (detailPageBuyForm) {
            product = ProductHelper.getProductFromDom(detailPageBuyForm);
        } else {
            let productId = event.detail.productId;
            let wishlistBtn = DomAccessHelper.querySelector(document, '.product-wishlist-' + productId);
            let productBox = wishlistBtn.closest('.product-box');
            product = ProductHelper.getProductFromDom(productBox);
        }
        if(!product){
            return;
        }
        if(window.ovrMultiTrackerDebugMode){
            console.group(this.tracker + ": AddToWishlist triggered");
            console.log(product);
            console.groupEnd();
        }
        this.track(product);
    }
}