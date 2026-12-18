import { jest } from '@jest/globals';

const handlers = {
    defaultCookie: jest.fn(),
    consentChanged: jest.fn(),
    usercentrics: jest.fn(),
    cookiebot: jest.fn(),
    consentmanager: jest.fn(),
    searchPerformed: jest.fn(),
};
const purgeIfMerchantConsentAbsent = jest.fn();
const startShopwareAnalytics = jest.fn();

jest.unstable_mockModule('./consent/default-cookie.js', () => ({ default: handlers.defaultCookie }));
jest.unstable_mockModule('./consent/subscriber.js', () => ({ default: handlers.consentChanged }));
jest.unstable_mockModule('./consent/usercentrics-cmp-v2.js', () => ({ default: handlers.usercentrics }));
jest.unstable_mockModule('./consent/cookiebot.js', () => ({ default: handlers.cookiebot }));
jest.unstable_mockModule('./consent/consentmanager-cmp.js', () => ({ default: handlers.consentmanager }));
jest.unstable_mockModule('./consent/merchant-consent.js', () => ({ purgeIfMerchantConsentAbsent }));
jest.unstable_mockModule('./event/track/search-performed-subscriber.js', () => ({ default: handlers.searchPerformed }));
jest.unstable_mockModule('./start-tracking.js', () => ({ default: startShopwareAnalytics }));

const { default: boot } = await import('./boot.js');

const expectNoHandlerCalled = () => {
    Object.values(handlers).forEach(handler => expect(handler).not.toHaveBeenCalled());
};

describe('src/boot.js', () => {
    beforeEach(() => {
        delete window._shopwareAnalytics;
        delete window.shopwareAnalytics;
        delete window._swaConsentGranted;
    });

    test('wires the document-based consent handlers to document, without core\'s emitter', () => {
        window.shopwareAnalytics = { trackingId: 'tracking-id', merchantConsent: true };
        delete document.$emitter;

        boot(window, document);

        expect(handlers.searchPerformed).toHaveBeenCalledWith(window._shopwareAnalytics);
        expect(handlers.defaultCookie).toHaveBeenCalledWith(document, window._shopwareAnalytics, expect.anything());
        expect(handlers.consentChanged).toHaveBeenCalledWith(document, window._shopwareAnalytics, expect.anything());
        expect(handlers.usercentrics).toHaveBeenCalledWith(window, window._shopwareAnalytics, expect.anything());
        expect(handlers.cookiebot).toHaveBeenCalledWith(window, window._shopwareAnalytics, expect.anything());
        expect(handlers.consentmanager).toHaveBeenCalledWith(window, window._shopwareAnalytics, expect.anything());
    });

    test('leaves a copy that already runs on the page alone', () => {
        const runningCopy = {};
        window._shopwareAnalytics = runningCopy;
        window.shopwareAnalytics = { trackingId: 'tracking-id', merchantConsent: true };

        boot(window, document);

        expect(window._shopwareAnalytics).toBe(runningCopy);
        expect(purgeIfMerchantConsentAbsent).not.toHaveBeenCalled();
        expectNoHandlerCalled();
    });

    test.each([
        ['no config', undefined],
        ['no tracking ID', { trackingId: '', merchantConsent: true }],
        ['no merchant consent', { trackingId: 'tracking-id', merchantConsent: false }],
    ])('only purges with %s', (_, shopwareAnalytics) => {
        window.shopwareAnalytics = shopwareAnalytics;

        boot(window, document);

        expect(purgeIfMerchantConsentAbsent).toHaveBeenCalledWith(window._shopwareAnalytics, shopwareAnalytics);
        expectNoHandlerCalled();
    });

    test('starts tracking when the storefront loaded the script after consent', () => {
        window.shopwareAnalytics = { trackingId: 'tracking-id', merchantConsent: true };
        window._swaConsentGranted = true;

        boot(window, document);

        expect(startShopwareAnalytics).toHaveBeenCalledTimes(1);
        expect(startShopwareAnalytics).toHaveBeenCalledWith(window._shopwareAnalytics);
    });

    test('does not start tracking twice when a consent handler already did', () => {
        window.shopwareAnalytics = { trackingId: 'tracking-id', merchantConsent: true };
        window._swaConsentGranted = true;
        handlers.defaultCookie.mockImplementation((target, analytics, plugin) => plugin.setConsentActive(true));

        boot(window, document);

        expect(startShopwareAnalytics).not.toHaveBeenCalled();
    });

    test('waits for a consent event without the storefront\'s consent', () => {
        window.shopwareAnalytics = { trackingId: 'tracking-id', merchantConsent: true };

        boot(window, document);

        expect(startShopwareAnalytics).not.toHaveBeenCalled();
    });
});
