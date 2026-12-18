import SummaryHelper from "../helper/summary.helper";
import BaseEvent from "./base.event";

export default class BaseViewSearchEvent extends BaseEvent {
    supports(controllerName, actionName) {
        return controllerName === 'search' && actionName === 'search';
    }

    execute() {
        let summary = SummaryHelper.getSummary();
        if(!summary){
            return;
        }
        if(window.ovrMultiTrackerDebugMode){
            console.group(this.tracker + ": ViewSearch triggered");
            console.log(summary);
            console.groupEnd();
        }

        this.track(summary);
    }
}