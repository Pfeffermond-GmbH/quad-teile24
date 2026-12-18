import startOnConsent from './start-on-consent.js';
import revokeConsent from './revoke-consent.js';

/**
 * @private
 * @param {Window} w
 * @param {ShopwareAnalytics} analytics
 * @param {ShopwareAnalyticsPlugin} plugin
 */
export default function handleConsentmanagerConsent(w, analytics, plugin) {
    if (w.useDefaultCookieConsent === true) {
        return;
    }

    if (typeof w.__cmp !== 'function') {
        return;
    }

    w.__cmp('addEventListener', ['consent', () => {
        const cmpData = w.__cmp('getCMPData');
        const vendorId = cmpData.vendorsList?.find((vendor) => vendor.name === 'Shopware Analytics')?.id ?? null;

        if (!vendorId) {
            revokeConsent(analytics, plugin);

            return;
        }

        const consent = cmpData.vendorConsents[vendorId] ?? false;

        if (consent) {
            startOnConsent(analytics, plugin);
        } else {
            revokeConsent(analytics, plugin);
        }
    }, false]);
}
