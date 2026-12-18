import startOnConsent from './start-on-consent.js';
import revokeConsent from './revoke-consent.js';

/**
 * @private
 * @param {Window} w
 * @param {ShopwareAnalytics} analytics
 * @param {ShopwareAnalyticsPlugin} plugin
 */
export default function handleCookiebotConsent(w, analytics, plugin) {
    if (window.useDefaultCookieConsent === true) {
        return;
    }

    w.addEventListener('CookiebotOnAccept', () => {
        /* eslint-disable no-undef */
        if (Cookiebot.consent.statistics) {
            startOnConsent(analytics, plugin);
        } else {
            revokeConsent(analytics, plugin);
        }
    });

    w.addEventListener('CookiebotOnDecline', () => {
        revokeConsent(analytics, plugin);
    });
}
