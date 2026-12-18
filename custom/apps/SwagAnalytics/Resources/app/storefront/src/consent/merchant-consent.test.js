import { hasMerchantConsent, purgeIfMerchantConsentAbsent } from './merchant-consent.js';
import ShopwareAnalytics from '../../lib/shopware-analytics.js';
import { ANONYMOUS_ID, USER_ID, USER_TRAITS } from '../../lib/constants.js';

describe('src/consent/merchant-consent.js', () => {
    afterEach(() => {
        globalThis.localStorage.clear();
    });

    describe('hasMerchantConsent', () => {
        it.each([
            [undefined, false],
            [null, false],
            [{}, false],
            [{ trackingId: '', merchantConsent: true }, false],
            [{ trackingId: 'id', merchantConsent: false }, false],
            [{ trackingId: 'id' }, false],
            [{ trackingId: 'id', merchantConsent: 'true' }, false],
            [{ trackingId: 'id', merchantConsent: true }, true],
        ])('for %o returns %s', (input, expected) => {
            expect(hasMerchantConsent(input)).toBe(expected);
        });
    });

    describe('purgeIfMerchantConsentAbsent', () => {
        const seedIdentity = (analytics) => {
            analytics._storage.setItem(USER_ID, JSON.stringify('customer-42'));
            analytics._storage.setItem(USER_TRAITS, JSON.stringify({ email: 'jane@example.com' }));
            analytics._storage.setItem(ANONYMOUS_ID, JSON.stringify('anon-1'));
        };

        it('purges persisted identity when merchant consent is revoked while a tracking ID exists', () => {
            const analytics = new ShopwareAnalytics();
            seedIdentity(analytics);

            const purged = purgeIfMerchantConsentAbsent(analytics, { trackingId: 'id', merchantConsent: false });

            expect(purged).toBe(true);
            expect(analytics.user.id).toBeNull();
            expect(analytics.user.traits).toBeNull();
            expect(analytics._storage.getItem(ANONYMOUS_ID)).toBeNull();
        });

        it('purges when there is no shopwareAnalytics config at all', () => {
            const analytics = new ShopwareAnalytics();
            seedIdentity(analytics);

            expect(purgeIfMerchantConsentAbsent(analytics, undefined)).toBe(true);
            expect(analytics.user.id).toBeNull();
        });

        it('keeps identity when merchant consent is granted', () => {
            const analytics = new ShopwareAnalytics();
            seedIdentity(analytics);

            const purged = purgeIfMerchantConsentAbsent(analytics, { trackingId: 'id', merchantConsent: true });

            expect(purged).toBe(false);
            expect(analytics.user.id).toBe('customer-42');
        });
    });
});
