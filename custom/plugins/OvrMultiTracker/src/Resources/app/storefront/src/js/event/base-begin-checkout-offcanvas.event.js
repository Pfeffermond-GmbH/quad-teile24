import DomAccessHelper from 'src/helper/dom-access.helper';
import BaseEvent from "./base.event";
import SummaryHelper from "../helper/summary.helper";

export default class BaseBeginCheckoutOffcanvasEvent extends BaseEvent
{
    supports(controllerName, actionName) {
        return true;
    }

    getEvents() {
        return {
            'offCanvasOpened': this._offCanvasOpened.bind(this)
        };
    }

    getPluginName() {
        return 'OffCanvasCart'
    }

    _offCanvasOpened() {
        DomAccessHelper.querySelector(document, '.begin-checkout-btn').addEventListener('click', this._onBeginCheckout.bind(this));
    }

    _onBeginCheckout() {
        if (!this.active) {
            return;
        }

        let offcanvasCart = DomAccessHelper.querySelector(document, '.offcanvas-cart').parentNode;
        let dataContainer = DomAccessHelper.querySelector(offcanvasCart, '.extended-analytics-cart');
        let summary = SummaryHelper.getSummary(dataContainer);
        if(window.ovrMultiTrackerDebugMode){
            console.group(this.tracker + ": BeginCheckout triggered");
            console.log(summary);
            console.groupEnd();
        }
        this.track(summary);
    }
}
