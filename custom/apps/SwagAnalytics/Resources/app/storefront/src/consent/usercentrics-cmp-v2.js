import startOnConsent from './start-on-consent.js';
import revokeConsent from './revoke-consent.js';

/**
 * @private
 * @param {Window} w
 * @param {ShopwareAnalytics} analytics
 * @param {ShopwareAnalyticsPlugin} plugin
 */
export default function handleUsercentricsConsent(w, analytics, plugin) {
    if (window.useDefaultCookieConsent === true) {
        return;
    }

    // Requires "Shopware Analytics" to be configured under Implementation -> Data Layer & Events -> Window Event
    w.addEventListener('Shopware Analytics', (e) => {
        if (e.detail && e.detail.event === 'consent_status') {
            if (e.detail['Shopware Analytics'] === true) {
                startOnConsent(analytics, plugin);
            } else {
                revokeConsent(analytics, plugin);
            }
        }
    });
}
