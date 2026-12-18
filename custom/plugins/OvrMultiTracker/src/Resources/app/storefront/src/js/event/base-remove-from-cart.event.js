import BaseEvent from "./base.event";
import DomAccessHelper from 'src/helper/dom-access.helper';
import ProductHelper from "../helper/product.helper";

export default class BaseRemoveFromCartEvent extends BaseEvent {
    supports() {
        return true;
    }

    execute() {
        document.addEventListener('click', this._onRemoveFromCart.bind(this));
    }

    _onRemoveFromCart(event) {
        if (!this.active) {
            return;
        }

        let form = event.target.closest('.cart-item-remove');
        if (!form) {
            return;
        }

        let number = DomAccessHelper.querySelector(form, '.extended-analytics-checkout-remove-number', false);
        let product;
        if (number) {
            product = ProductHelper.getProductByNumber(number.value);
        } else {
            product = ProductHelper.getProductFromDom(form);
        }

        if(!product){
            return;
        }

        if(window.ovrMultiTrackerDebugMode){
            console.group(this.tracker + ": RemoveFromCart triggered");
            console.log(product);
            console.groupEnd();
        }

        this.track(product);
    }
}