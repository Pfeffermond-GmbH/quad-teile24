import BaseEvent from "./base.event";
import SummaryEntity from "../entity/summary.entity";

export default class BaseSearchAjaxEvent extends BaseEvent {
    supports() {
        return true;
    }

    getPluginName() {
        return 'SearchWidget';
    }

    getEvents() {
        return {
            'handleInputEvent': this._onSearch.bind(this),
        };
    }

    _onSearch(event) {
        if (!this.active) {
            return;
        }

        let summary = new SummaryEntity({
            'searchString': event.detail.value
        });

        if(window.ovrMultiTrackerDebugMode){
            console.group(this.tracker + ": Search triggered");
            console.log(summary);
            console.groupEnd();
        }

        this.track(summary);
    }
}
