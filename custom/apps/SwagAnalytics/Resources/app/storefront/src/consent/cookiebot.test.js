import { jest } from '@jest/globals';
import ShopwareAnalytics from '../../lib/shopware-analytics.js'

const startShopwareAnalytics = jest.fn();
jest.unstable_mockModule('../start-tracking.js', () => ({
    default: startShopwareAnalytics,
}));

const { default: handleCookiebotConsent } = await import('./cookiebot.js');

function createPluginMock(isConsentActive = false) {
    const plugin = {
        isConsentActive,
        setConsentActive: jest.fn((active) => {
            plugin.isConsentActive = active;
        }),
    };

    return plugin;
}

globalThis.Cookiebot = {
    consent: {
        statistics: false,
    },
};

describe('src/consent/cookiebot.js', () => {
    beforeEach(() => {
        window.useDefaultCookieConsent = false;

        globalThis.Cookiebot.consent.statistics = false;
    });

    test('does not add event listener if default cookie consent is enabled', () => {
        window.useDefaultCookieConsent = true;

        const eventTarget = new EventTarget();
        const addEventListenerSpy = jest.spyOn(eventTarget, 'addEventListener');

        handleCookiebotConsent(window, new ShopwareAnalytics, createPluginMock());

        expect(addEventListenerSpy).not.toHaveBeenCalled();
    });

    test('adds event listener if default cookie consent is disabled', () => {
        const eventTarget = new EventTarget();
        const addEventListenerSpy = jest.spyOn(eventTarget, 'addEventListener');

        handleCookiebotConsent(eventTarget, new ShopwareAnalytics(), createPluginMock());

        expect(addEventListenerSpy).toHaveBeenCalledWith('CookiebotOnAccept', expect.any(Function));
        expect(addEventListenerSpy).toHaveBeenCalledWith('CookiebotOnDecline', expect.any(Function));
    });

    test('starts Shopware Analytics if statistics consent is given', async () => {
        globalThis.Cookiebot.consent.statistics = true;

        const eventTarget = new EventTarget();
        const analytics = new ShopwareAnalytics();
        const clearStorageSpy = jest.spyOn(analytics, 'clearStorage');

        handleCookiebotConsent(eventTarget, analytics, createPluginMock());

        eventTarget.dispatchEvent(new CustomEvent('CookiebotOnAccept'));

        expect(startShopwareAnalytics).toHaveBeenCalled();
        expect(clearStorageSpy).not.toHaveBeenCalled();
    });

    test('resets Shopware Analytics if statistics consent is not given', async () => {
        const eventTarget = new EventTarget();
        const analytics = new ShopwareAnalytics();
        const clearStorageSpy = jest.spyOn(analytics, 'clearStorage');

        handleCookiebotConsent(eventTarget, analytics, createPluginMock());

        eventTarget.dispatchEvent(new CustomEvent('CookiebotOnAccept'));

        expect(startShopwareAnalytics).not.toHaveBeenCalled();
        expect(clearStorageSpy).toHaveBeenCalled();
    });

    test('resets Shopware Analytics if statistics consent is revoked', async () => {
        const eventTarget = new EventTarget();
        const analytics = new ShopwareAnalytics();
        const clearStorageSpy = jest.spyOn(analytics, 'clearStorage');

        handleCookiebotConsent(eventTarget, analytics, createPluginMock());

        eventTarget.dispatchEvent(new CustomEvent('CookiebotOnDecline'));

        expect(startShopwareAnalytics).not.toHaveBeenCalled();
        expect(clearStorageSpy).toHaveBeenCalled();
    });

    test('does not start again when Cookiebot confirms the consent the storefront already started with', () => {
        globalThis.Cookiebot.consent.statistics = true;

        const eventTarget = new EventTarget();
        const plugin = createPluginMock(true);

        handleCookiebotConsent(eventTarget, new ShopwareAnalytics(), plugin);

        eventTarget.dispatchEvent(new CustomEvent('CookiebotOnAccept'));

        expect(startShopwareAnalytics).not.toHaveBeenCalled();
        expect(plugin.setConsentActive).not.toHaveBeenCalled();
    });
});
