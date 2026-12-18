import DomAccessHelper from 'src/helper/dom-access.helper';
import BaseEvent from "./base.event";
import SummaryHelper from "../helper/summary.helper";

export default class BaseBeginCheckoutCartEvent extends BaseEvent
{
    supports(controllerName, actionName) {
        return controllerName === 'checkout' && actionName === 'cartpage';
    }

    execute() {
        const beginCheckoutBtn = DomAccessHelper.querySelector(document, '.begin-checkout-btn', false);

        if (!beginCheckoutBtn) {
            return;
        }

        beginCheckoutBtn.addEventListener('click', this._onBeginCheckout.bind(this));
    }

    _onBeginCheckout() {
        if (!this.active) {
            return;
        }

        let summary = SummaryHelper.getSummary();
        if(!summary){
            return;
        }
        if(window.ovrMultiTrackerDebugMode){
            console.group(this.tracker + ": BeginCheckout triggered");
            console.log(summary);
            console.groupEnd();
        }
        this.track(summary);
    }
}
