import BaseEvent from "./base.event";

export default class BaseLoginEvent extends BaseEvent {
    supports(controllerName, actionName) {
        return (controllerName === 'auth' && actionName === 'loginpage') || (controllerName === 'register' && actionName === 'checkoutregisterpage');
    }

    getPluginName() {
        return 'FormValidation';
    }

    getEvents() {
        return {
            'onFormSubmit': this._onFormSubmit.bind(this),
            'beforeSubmit':  this._onFormSubmit.bind(this),
        };
    }

    _onFormSubmit(event) {
        if (!event.target.classList.contains('login-form') || !event.detail.validity) {
            return;
        }

        if (!this.active) {
            return;
        }

        if(this.tracked){
            return;
        }
        this.tracked = true;

        if(window.ovrMultiTrackerDebugMode){
            console.log(this.tracker + ": Login triggered");
        }

        this.track();
    }
}
