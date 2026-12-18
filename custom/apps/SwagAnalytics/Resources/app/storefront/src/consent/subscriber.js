import startOnConsent from './start-on-consent.js';
import revokeConsent from './revoke-consent.js';

const CONSENT_CHANGED_EVENT = 'sw-analytics-consent';

/**
 * @private
 * @param {EventTarget} eventTarget
 * @param {ShopwareAnalytics} analytics
 * @param {ShopwareAnalyticsPlugin} plugin
 */
export default function handleConsentChangedEvent(eventTarget, analytics, plugin) {
    if (window.useDefaultCookieConsent) {
        return;
    }

    eventTarget.addEventListener(CONSENT_CHANGED_EVENT, (e) => {
        if (e.detail?.consent === true) {
            startOnConsent(analytics, plugin);
        } else {
            revokeConsent(analytics, plugin);
        }
    });
}
