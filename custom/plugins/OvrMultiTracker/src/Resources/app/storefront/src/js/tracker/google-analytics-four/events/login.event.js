import BaseLoginEvent from "../../../event/base-login.event";

export default class LoginEvent extends BaseLoginEvent {
    tracker = 'Google Analytics Four';

    track() {
        gtag('event', 'login', {
            'send_to': 'gafour',
            'method': 'mail'
        });
    }
}
