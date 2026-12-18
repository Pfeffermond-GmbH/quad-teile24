import { jest } from '@jest/globals';
import ShopwareAnalytics from '../../lib/shopware-analytics.js';
import ShopwareAnalyticsPlugin from '../../lib/analytics-plugin-shopware.js';
import revokeConsent from './revoke-consent.js';

describe('src/consent/revoke-consent.js', () => {
    test('deactivates consent and clears the storage', () => {
        const analytics = new ShopwareAnalytics();
        const plugin = new ShopwareAnalyticsPlugin('tracking-id');
        plugin.setConsentActive(true);
        const clearStorage = jest.spyOn(analytics, 'clearStorage');

        revokeConsent(analytics, plugin);

        expect(plugin.isConsentActive).toBe(false);
        expect(clearStorage).toHaveBeenCalledTimes(1);
    });
});
