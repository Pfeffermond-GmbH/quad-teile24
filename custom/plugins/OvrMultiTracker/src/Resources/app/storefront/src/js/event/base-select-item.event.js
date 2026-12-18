import ProductHelper from "../helper/product.helper";
import BaseEvent from "./base.event";
import DomAccessHelper from 'src/helper/dom-access.helper';

export default class BaseSelectItemEvent extends BaseEvent {
    supports(controllerName, actionName) {
        return (controllerName === 'navigation' && actionName === 'index')
            || (controllerName === 'navigation' && actionName === 'home')
            || (controllerName === 'search' && actionName === 'search');
    }

    execute() {
        const productImageLinks = DomAccessHelper.querySelectorAll(document, '.product-image-link', false);
        if (productImageLinks) {
            productImageLinks.forEach(link => {
                let productBox = link.closest('.product-box');
                link.addEventListener('click', this._onSelectItem.bind(this, productBox));
            });
        }

        const productNameLinks = DomAccessHelper.querySelectorAll(document, '.product-name', false);
        if (productNameLinks) {
            productNameLinks.forEach(link => {
                let productBox = link.closest('.product-box');
                link.addEventListener('click', this._onSelectItem.bind(this, productBox));
            });
        }
    }

    _onSelectItem(productBox) {
        if (!this.active) {
            return;
        }

        let helper = ProductHelper.getProductFromDom(productBox);
        if(!helper){
            return;
        }

        if(window.ovrMultiTrackerDebugMode){
            console.group(this.tracker + ": SelectItem triggered");
            console.log(helper);
            console.groupEnd();
        }

        this.track(helper);
    }
}