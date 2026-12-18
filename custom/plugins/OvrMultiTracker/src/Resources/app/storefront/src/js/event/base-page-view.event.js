import BaseEvent from "./base.event";
import ProductHelper from "../helper/product.helper";

export default class BasePageViewEvent extends BaseEvent {
    supports(controllerName, actionName) {
        return true;
    }

    execute() {
        let products = ProductHelper.getProductsFromDom();

        if(window.ovrMultiTrackerDebugMode){
            console.group(this.tracker + ": PageView triggered");
            console.log(products);
            console.groupEnd();
        }

        this.track(products);
    }
}
