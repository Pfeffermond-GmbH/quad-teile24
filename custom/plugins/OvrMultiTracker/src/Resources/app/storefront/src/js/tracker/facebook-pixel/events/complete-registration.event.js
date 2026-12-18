import BaseCompleteRegistrationEvent from "../../../event/base-complete-registration.event";

export default class CompleteRegistrationEvent extends BaseCompleteRegistrationEvent {
    tracker = 'Facebook Pixel';

    track(event) {
        fbq('track', 'CompleteRegistration', {
            'content_name': window.actionName,
            'status': event.detail.validity,
            'currency': window.currency,
            'value': 0
        });
    }

}