/**
 * Effective merchant-level tracking consent.
 *
 * Tracking may only happen when a tracking ID is configured AND the merchant has
 * explicitly granted consent. Anything else (missing config, consent revoked, or the
 * merchant consent `true -> false` transition) counts as "no consent".
 *
 * @param {{trackingId?: string, merchantConsent?: boolean}|undefined|null} shopwareAnalytics
 * @returns {boolean}
 */
export function hasMerchantConsent(shopwareAnalytics) {
    return Boolean(shopwareAnalytics)
        && shopwareAnalytics.trackingId !== undefined
        && shopwareAnalytics.trackingId !== ''
        && shopwareAnalytics.merchantConsent === true;
}

/**
 * Idempotently purges all persisted analytics identity whenever effective merchant
 * consent is absent. This ensures customer PII collected during an earlier consented
 * session is removed the moment the merchant disables analytics.
 *
 * @param {import('../../lib/shopware-analytics.js').default} analytics
 * @param {{trackingId?: string, merchantConsent?: boolean}|undefined|null} shopwareAnalytics
 * @returns {boolean} whether a purge was performed
 */
export function purgeIfMerchantConsentAbsent(analytics, shopwareAnalytics) {
    if (hasMerchantConsent(shopwareAnalytics)) {
        return false;
    }

    analytics.clearStorage();

    return true;
}
