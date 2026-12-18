import DomAccessHelper from 'src/helper/dom-access.helper';
import ProductHelper from "../helper/product.helper";
import BaseEvent from "./base.event";

export default class BaseViewCategoryEvent extends BaseEvent {
    supports(controllerName, actionName) {
        return (controllerName === 'navigation' && actionName === 'index');
    }

    execute() {
        if (!this.active) {
            return;
        }

        let listingWrapper = DomAccessHelper.querySelector(document, '.cms-element-product-listing-wrapper', false);
        let productCollection = ProductHelper.getProductsFromDom(listingWrapper);

        if(window.ovrMultiTrackerDebugMode){
            console.group(this.tracker + ": ViewCategory triggered");
            console.log(productCollection);
            console.groupEnd();
        }

        this.track(productCollection);
    }
}