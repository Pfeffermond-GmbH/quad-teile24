import { jest } from '@jest/globals';
import ShopwareAnalytics from '../../lib/shopware-analytics.js'

const startShopwareAnalytics = jest.fn();
jest.unstable_mockModule('../start-tracking.js', () => ({
    default: startShopwareAnalytics,
}));

const { default: handleConsentChangedEvent } = await import('./subscriber.js');

function createPluginMock(isConsentActive = false) {
    const plugin = {
        isConsentActive,
        setConsentActive: jest.fn((active) => {
            plugin.isConsentActive = active;
        }),
    };

    return plugin;
}

function publishConsent(eventTarget, detail) {
    eventTarget.dispatchEvent(new CustomEvent('sw-analytics-consent', { detail }));
}

describe('src/consent/subscriber.js', () => {
    beforeEach(() => {
        window.useDefaultCookieConsent = false;

        window.shopwareAnalytics = {
            merchantConsent: true,
        };
    });

    test('does not listen for sw-analytics-consent if default cookie consent is enabled', () => {
        window.useDefaultCookieConsent = true;

        const eventTarget = new EventTarget();
        const addEventListenerSpy = jest.spyOn(eventTarget, 'addEventListener');
        const shopwareAnalytics = new ShopwareAnalytics();
        const clearStorageSpy = jest.spyOn(shopwareAnalytics, 'clearStorage');

        handleConsentChangedEvent(eventTarget, shopwareAnalytics, createPluginMock());

        expect(addEventListenerSpy).not.toHaveBeenCalled();
        expect(startShopwareAnalytics).not.toHaveBeenCalled();
        expect(clearStorageSpy).not.toHaveBeenCalled();
    });

    test('listens for sw-analytics-consent if default cookie consent is not used', () => {
        const eventTarget = new EventTarget();
        const addEventListenerSpy = jest.spyOn(eventTarget, 'addEventListener');
        const shopwareAnalytics = new ShopwareAnalytics();
        const clearStorageSpy = jest.spyOn(shopwareAnalytics, 'clearStorage');

        handleConsentChangedEvent(eventTarget, shopwareAnalytics, createPluginMock());

        expect(addEventListenerSpy).toHaveBeenCalledWith('sw-analytics-consent', expect.any(Function));
        expect(startShopwareAnalytics).not.toHaveBeenCalled();
        expect(clearStorageSpy).not.toHaveBeenCalled();
    });

    test('starts Shopware Analytics when consent is given', () => {
        const eventTarget = new EventTarget();
        const shopwareAnalytics = new ShopwareAnalytics();
        const clearStorageSpy = jest.spyOn(shopwareAnalytics, 'clearStorage');
        const plugin = createPluginMock();

        handleConsentChangedEvent(eventTarget, shopwareAnalytics, plugin);
        publishConsent(eventTarget, { consent: true });

        expect(plugin.setConsentActive).toHaveBeenCalledWith(true);
        expect(startShopwareAnalytics).toHaveBeenCalledWith(shopwareAnalytics);
        expect(clearStorageSpy).not.toHaveBeenCalled();
    });

    test.each([
        ['revoked', { consent: false }],
        ['sent without details', undefined],
    ])('resets Shopware Analytics when consent is %s', (_, detail) => {
        const eventTarget = new EventTarget();
        const analytics = new ShopwareAnalytics();
        const clearStorageSpy = jest.spyOn(analytics, 'clearStorage');
        const plugin = createPluginMock();

        handleConsentChangedEvent(eventTarget, analytics, plugin);
        publishConsent(eventTarget, detail);

        expect(plugin.setConsentActive).toHaveBeenCalledWith(false);
        expect(startShopwareAnalytics).not.toHaveBeenCalled();
        expect(clearStorageSpy).toHaveBeenCalled();
    });

    test('reacts to the event dispatched on document', () => {
        const addEventListenerSpy = jest.spyOn(document, 'addEventListener');
        const analytics = new ShopwareAnalytics();

        handleConsentChangedEvent(document, analytics, createPluginMock());
        publishConsent(document, { consent: true });

        expect(startShopwareAnalytics).toHaveBeenCalledWith(analytics);

        document.removeEventListener(...addEventListenerSpy.mock.calls[0]);
    });

    test('starts Shopware Analytics once when consent is given repeatedly', () => {
        const eventTarget = new EventTarget();

        handleConsentChangedEvent(eventTarget, new ShopwareAnalytics(), createPluginMock());
        publishConsent(eventTarget, { consent: true });
        publishConsent(eventTarget, { consent: true });

        expect(startShopwareAnalytics).toHaveBeenCalledTimes(1);
    });

    test('starts Shopware Analytics again when consent is given after a revoke', () => {
        const eventTarget = new EventTarget();

        handleConsentChangedEvent(eventTarget, new ShopwareAnalytics(), createPluginMock());
        publishConsent(eventTarget, { consent: true });
        publishConsent(eventTarget, { consent: false });
        publishConsent(eventTarget, { consent: true });

        expect(startShopwareAnalytics).toHaveBeenCalledTimes(2);
    });
});
