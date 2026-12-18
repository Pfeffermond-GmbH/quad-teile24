import { jest } from '@jest/globals';
import ShopwareAnalytics from '../../lib/shopware-analytics.js';
import ShopwareAnalyticsPlugin from '../../lib/analytics-plugin-shopware.js';

const startShopwareAnalytics = jest.fn();
jest.unstable_mockModule('../start-tracking.js', () => ({
    default: startShopwareAnalytics,
}));

const { default: startOnConsent } = await import('./start-on-consent.js');

describe('src/consent/start-on-consent.js', () => {
    test('activates consent and starts tracking', () => {
        const analytics = new ShopwareAnalytics();
        const plugin = new ShopwareAnalyticsPlugin('tracking-id');

        startOnConsent(analytics, plugin);

        expect(plugin.isConsentActive).toBe(true);
        expect(startShopwareAnalytics).toHaveBeenCalledTimes(1);
        expect(startShopwareAnalytics).toHaveBeenCalledWith(analytics);
    });

    test('does not start again while consent is active', () => {
        const analytics = new ShopwareAnalytics();
        const plugin = new ShopwareAnalyticsPlugin('tracking-id');

        startOnConsent(analytics, plugin);
        startOnConsent(analytics, plugin);

        expect(startShopwareAnalytics).toHaveBeenCalledTimes(1);
    });

    test('starts again after consent was revoked', () => {
        const analytics = new ShopwareAnalytics();
        const plugin = new ShopwareAnalyticsPlugin('tracking-id');

        startOnConsent(analytics, plugin);
        plugin.setConsentActive(false);
        startOnConsent(analytics, plugin);

        expect(startShopwareAnalytics).toHaveBeenCalledTimes(2);
    });
});
