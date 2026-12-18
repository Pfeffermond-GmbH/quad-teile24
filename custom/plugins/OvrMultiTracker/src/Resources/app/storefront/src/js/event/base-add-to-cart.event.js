import ProductHelper from "../helper/product.helper";
import BaseEvent from "./base.event";

export default class BaseAddToCartEvent extends BaseEvent {
    supports(controllerName, actionName) {
        return true;
    }

    getPluginName() {
        return 'AddToCart';
    }

    getEvents() {
        let swkWebAddToCart = document.querySelector("button[data-swkweb-product-set-submit]");
        if (swkWebAddToCart) {
            swkWebAddToCart.addEventListener('click', event => {
                let buyForm = event.target.closest('form');
                let eventObj = {
                    target: buyForm
                };
                this._beforeFormSubmit(eventObj);
            });
        }
        return {
            'beforeFormSubmit': this._beforeFormSubmit.bind(this)
        };
    }

    _beforeFormSubmit(event) {
        if (!this.active) {
            return;
        }
        let target = event.target;
        let productBox = target.closest('.product-box');
        let product;
        if (productBox) {
            product = ProductHelper.getProductFromDom(productBox);
        } else {
            product = ProductHelper.getProductFromDom(target);
        }
        if (window.ovrMultiTrackerDebugMode) {
            console.group(this.tracker + ": AddToCart triggered");
            console.log(product);
            console.groupEnd();
        }
        this.track(product);
    }
}