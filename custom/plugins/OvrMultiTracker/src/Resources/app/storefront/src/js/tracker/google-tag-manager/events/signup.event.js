import BaseCompleteRegistrationEvent from "../../../event/base-complete-registration.event";

export default class SignupEvent extends BaseCompleteRegistrationEvent {
    tracker = 'Google Tag Manager';

    track() {
        dataLayer.push({
            'event': 'sign_up'
        });
    }
}
