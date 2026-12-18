import BaseEvent from "./base.event";
import SummaryHelper from "../helper/summary.helper";

export default class BaseViewCartEvent extends BaseEvent {
    supports(controllerName, actionName) {
        return controllerName === 'checkout' && actionName === 'cartpage';
    }

    execute() {
        if (!this.active) {
            return;
        }

        let summary = SummaryHelper.getSummary();
        if (!summary) {
            return;
        }
        if (window.ovrMultiTrackerDebugMode) {
            console.group(this.tracker + ": BeginCheckout triggered");
            console.log(summary);
            console.groupEnd();
        }
        this.track(summary);
    }
}
