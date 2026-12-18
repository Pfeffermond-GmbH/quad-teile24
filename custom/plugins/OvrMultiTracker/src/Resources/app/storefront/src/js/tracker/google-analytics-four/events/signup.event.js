import BaseCompleteRegistrationEvent from "../../../event/base-complete-registration.event";

export default class SignupEvent extends BaseCompleteRegistrationEvent {
    tracker = 'Google Analytics Four';

    track() {
        gtag('event', 'sign_up', {
            'send_to': 'gafour',
            'method': 'mail'
        });
    }
}
