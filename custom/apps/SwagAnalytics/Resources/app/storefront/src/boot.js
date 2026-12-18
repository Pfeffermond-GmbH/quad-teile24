import handleDefaultCookieConsent from './consent/default-cookie.js';
import handleUsercentricsConsent from './consent/usercentrics-cmp-v2.js';

import ShopwareAnalytics from '../lib/shopware-analytics.js';
import ShopwareAnalyticsPlugin from '../lib/analytics-plugin-shopware.js';
import handleConsentmanagerConsent from './consent/consentmanager-cmp.js';
import handleConsentChangedEvent from './consent/subscriber.js';
import handleCookiebotConsent from './consent/cookiebot.js';
import handleSearchPerformedEvent from './event/track/search-performed-subscriber.js';
import { purgeIfMerchantConsentAbsent } from './consent/merchant-consent.js';
import startOnConsent from './consent/start-on-consent.js';

/**
 * @private
 * @param {Window} win
 * @param {Document} doc
 */
export default function boot(win, doc) {
    // A theme compiled with an earlier app version can still run its own copy on this page.
    if (win._shopwareAnalytics !== undefined) {
        return;
    }

    const analytics = win._shopwareAnalytics = new ShopwareAnalytics({
        debug: win.shopwareAnalytics?.debug ?? false,
        app: 'storefront',
    });

    // Purge any persisted analytics identity whenever effective merchant consent is absent.
    // This also covers the merchant consent `true -> false` transition while a tracking ID
    // still exists, which previously left customer PII behind on the device.
    purgeIfMerchantConsentAbsent(analytics, win.shopwareAnalytics);

    if (!win.shopwareAnalytics || win.shopwareAnalytics.trackingId === '') {
        return;
    }

    const shopwareAnalyticsPlugin = new ShopwareAnalyticsPlugin(win.shopwareAnalytics.trackingId);

    analytics.use(shopwareAnalyticsPlugin);

    if (win.shopwareAnalytics.merchantConsent !== true) {
        return;
    }

    handleSearchPerformedEvent(analytics);

    // Shopware default cookie consent
    handleDefaultCookieConsent(doc, analytics, shopwareAnalyticsPlugin);

    // Usercentrics Web CMP v2
    handleUsercentricsConsent(win, analytics, shopwareAnalyticsPlugin);

    // Cookiebot
    handleCookiebotConsent(win, analytics, shopwareAnalyticsPlugin);

    // consentmanager CMP
    handleConsentmanagerConsent(win, analytics, shopwareAnalyticsPlugin);

    // Generic consent change event
    handleConsentChangedEvent(doc, analytics, shopwareAnalyticsPlugin);

    // The storefront only loads this script after consent, so the consent event itself may already be gone.
    if (win._swaConsentGranted === true) {
        startOnConsent(analytics, shopwareAnalyticsPlugin);
    }
}
