import BaseEvent from "./base.event";

export default class BaseCompleteRegistrationEvent extends BaseEvent {
    supports(controllerName, actionName) {
        if (controllerName === 'register' && actionName === 'checkoutregisterpage') {
            return true;
        }

        if (controllerName === 'auth' && actionName === 'loginpage') {
            return true;
        }

        if (controllerName === 'register' && actionName === 'accountregisterpage') {
            return true;
        }

        return false;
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
        if (!event.target.classList.contains('register-form')) {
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
            console.log(this.tracker + ": CompleteRegistration triggered");
        }

        this.track(event);
    }
}
