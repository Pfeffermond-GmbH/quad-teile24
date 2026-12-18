import DomAccessHelper from 'src/helper/dom-access.helper';
import ProductHelper from "../helper/product.helper";
import BaseEvent from "./base.event";

export default class BaseViewProductEvent extends BaseEvent {
    supports(controllerName, actionName) {
        return controllerName === 'product' && actionName === 'index';
    }

    execute() {
        let form = DomAccessHelper.querySelector(document, '#productDetailPageBuyProductForm');
        let product = ProductHelper.getProductFromDom(form);

        if(window.ovrMultiTrackerDebugMode){
            console.group(this.tracker + ": ViewProduct triggered");
            console.log(product);
            console.groupEnd();
        }

        this.track(product);
    }
}