import BasePurchaseEvent from "../../../event/base-purchase.event";
import DomAccessHelper from 'src/helper/dom-access.helper';

export default class ConversionEvent extends BasePurchaseEvent {
    tracker = 'Google Ads';

    track(summary) {
        let target = DomAccessHelper.querySelector(document, '#google-ads-conversion-target', true).value;

        let userData = this.getUserData();
        if (Object.keys(userData).length > 0) {
            gtag('set', 'user_data', userData);
        }

        gtag('event', 'conversion', {
            'send_to': target,
            'value': summary.value,
            'currency': summary.currency,
            'transaction_id': summary.transactionId
        });
    }

    getUserData() {
        let email = DomAccessHelper.querySelector(document, '#google-ads-enhanced-conversions-email', false)?.textContent;
        let phoneNumber = DomAccessHelper.querySelector(document, '#google-ads-enhanced-conversions-phone-number', false)?.textContent;
        let firstName = DomAccessHelper.querySelector(document, '#google-ads-enhanced-conversions-address-first-name', false)?.textContent;
        let lastName = DomAccessHelper.querySelector(document, '#google-ads-enhanced-conversions-address-last-name', false)?.textContent;
        let street = DomAccessHelper.querySelector(document, '#google-ads-enhanced-conversions-address-street', false)?.textContent;
        let city = DomAccessHelper.querySelector(document, '#google-ads-enhanced-conversions-address-city', false)?.textContent;
        let postalCode = DomAccessHelper.querySelector(document, '#google-ads-enhanced-conversions-address-postal-code', false)?.textContent;
        let country = DomAccessHelper.querySelector(document, '#google-ads-enhanced-conversions-address-country', false)?.textContent;

        let userData = {};
        if (email) {
            userData['email'] = email;
        }
        if (phoneNumber) {
            userData['phone_number'] = phoneNumber;
        }

        if (firstName || lastName || street || postalCode || country) {
            userData['address'] = {};
        }

        if (firstName) {
            userData.address['first_name'] = firstName;
        }
        if (lastName) {
            userData.address['last_name'] = lastName;
        }
        if (street) {
            userData.address['street'] = street;
        }
        if (city) {
            userData.address['city'] = city;
        }
        if (postalCode) {
            userData.address['postal_code'] = postalCode;
        }
        if (country) {
            userData.address['country'] = country;
        }

        return userData;
    }
}