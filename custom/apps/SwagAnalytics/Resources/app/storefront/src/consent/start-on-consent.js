import startShopwareAnalytics from '../start-tracking.js';

/**
 * CMPs repeat their consent events and boot may already have started tracking,
 * so only the switch to active consent starts it.
 * @private
 * @param {ShopwareAnalytics} analytics
 * @param {ShopwareAnalyticsPlugin} plugin
 */
export default function startOnConsent(analytics, plugin) {
    if (plugin.isConsentActive) {
        return;
    }

    plugin.setConsentActive(true);
    startShopwareAnalytics(analytics);
}
