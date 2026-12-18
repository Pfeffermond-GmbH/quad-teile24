/**
 * @private
 * @param {ShopwareAnalytics} analytics
 * @param {ShopwareAnalyticsPlugin} plugin
 */
export default function revokeConsent(analytics, plugin) {
    plugin.setConsentActive(false);
    analytics.clearStorage();
}
