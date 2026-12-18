import BaseLoginEvent from "../../../event/base-login.event";

export default class LoginEvent extends BaseLoginEvent {
    tracker = 'Google Tag Manager';

    track() {
        dataLayer.push({
            'event': 'login'
        });
    }
}
