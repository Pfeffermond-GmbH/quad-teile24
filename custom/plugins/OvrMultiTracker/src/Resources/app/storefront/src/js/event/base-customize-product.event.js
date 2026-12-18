import BaseEvent from "./base.event";

export default class BaseCustomizeProductEvent extends BaseEvent {
    supports(controllerName, actionName) {
        return controllerName === 'product' && actionName === 'index';
    }

    getPluginName() {
        return 'VariantSwitch';
    }

    getEvents() {
        return {
            'onChange': this._beforeOnChange.bind(this)
        };
    }

    _beforeOnChange() {
        if (!this.active) {
            return;
        }

        if(window.ovrMultiTrackerDebugMode){
            console.log(this.tracker + ": CustomizeProduct triggered");
        }

        this.track();
    }
}