import { jest } from '@jest/globals';
import ShopwareAnalytics from '../../lib/shopware-analytics.js'

const startShopwareAnalytics = jest.fn();
jest.unstable_mockModule('../start-tracking.js', () => ({
    default: startShopwareAnalytics,
}));

const { default: handleDefaultCookieConsent } = await import('./default-cookie.js');

function createPluginMock(isConsentActive = false) {
    const plugin = {
        isConsentActive,
        setConsentActive: jest.fn((active) => {
            plugin.isConsentActive = active;
        }),
    };

    return plugin;
}

function publishCookieUpdate(eventTarget, detail) {
    eventTarget.dispatchEvent(new CustomEvent('CookieConfiguration_Update', { detail }));
}

describe('src/consent/default-cookie.js', () => {
    beforeEach(() => {
        window.shopwareAnalytics ??= {};
        window.useDefaultCookieConsent = true;

        document.cookie = '_swa_consent_enabled= ;expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/';
        document.cookie = '_swa_something=1; path=/';
        document.cookie = 'wrong_prefix_swa_consent_enabled=1; path=/';
        document.cookie = 'completely_different=1; path=/';
    });

    afterEach(() => {
        window.history.pushState({}, '', '/');
        document.cookie = '_swa_consent_enabled_old=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/';
    });

    test('it listens for cookie configuration updates on the given target', () => {
        const eventTarget = new EventTarget();
        const addEventListenerSpy = jest.spyOn(eventTarget, 'addEventListener');

        handleDefaultCookieConsent(eventTarget, new ShopwareAnalytics(), createPluginMock());

        expect(addEventListenerSpy).toHaveBeenCalledWith('CookieConfiguration_Update', expect.any(Function));
    });

    test('it does not listen if default cookie consent is disabled', () => {
        window.useDefaultCookieConsent = false;

        const eventTarget = new EventTarget();
        const addEventListenerSpy = jest.spyOn(eventTarget, 'addEventListener');

        handleDefaultCookieConsent(eventTarget, new ShopwareAnalytics(), createPluginMock());

        expect(addEventListenerSpy).not.toHaveBeenCalled();
    });

    test.each([
        ['1'],
        ['0'],
    ])('starts Shopware Analytics if the consent cookie holds %s', (value) => {
        document.cookie = `_swa_consent_enabled=${value}; path=/`;

        const analytics = new ShopwareAnalytics();
        const plugin = createPluginMock();

        handleDefaultCookieConsent(new EventTarget(), analytics, plugin);

        expect(plugin.setConsentActive).toHaveBeenCalledWith(true);
        expect(startShopwareAnalytics).toHaveBeenCalledWith(analytics);
    });

    test.each([
        ['missing', null],
        ['empty', '_swa_consent_enabled=; path=/'],
        ['only a longer name', '_swa_consent_enabled_old=1; path=/'],
    ])('resets Shopware Analytics if the consent cookie is %s', (_, cookie) => {
        if (cookie) {
            document.cookie = cookie;
        }

        const analytics = new ShopwareAnalytics();
        const clearStorageSpy = jest.spyOn(analytics, 'clearStorage');
        const plugin = createPluginMock();

        handleDefaultCookieConsent(new EventTarget(), analytics, plugin);

        expect(plugin.setConsentActive).toHaveBeenCalledWith(false);
        expect(clearStorageSpy).toHaveBeenCalled();
        expect(startShopwareAnalytics).not.toHaveBeenCalled();
    });

    test('does nothing if cookie is not in details', () => {
        const eventTarget = new EventTarget();
        const analytics = new ShopwareAnalytics();
        const clearStorageSpy = jest.spyOn(analytics, 'clearStorage');
        const plugin = createPluginMock();

        handleDefaultCookieConsent(eventTarget, analytics, plugin);
        publishCookieUpdate(eventTarget, {});

        expect(startShopwareAnalytics).not.toHaveBeenCalled();
        expect(plugin.setConsentActive).toHaveBeenCalledTimes(1);
        expect(clearStorageSpy).toHaveBeenCalledTimes(1);
    });

    test('starts Shopware Analytics if cookie is enabled', () => {
        const eventTarget = new EventTarget();
        const analytics = new ShopwareAnalytics();
        const plugin = createPluginMock();

        handleDefaultCookieConsent(eventTarget, analytics, plugin);
        publishCookieUpdate(eventTarget, { '_swa_consent_enabled': 1 });

        expect(plugin.setConsentActive).toHaveBeenLastCalledWith(true);
        expect(startShopwareAnalytics).toHaveBeenCalledWith(analytics);
    });

    test('removes only the analytics cookies, also from a nested page, if cookie is disabled', () => {
        window.history.pushState({}, '', '/checkout/finish');

        const eventTarget = new EventTarget();
        const analytics = new ShopwareAnalytics();
        const clearStorageSpy = jest.spyOn(analytics, 'clearStorage');
        const plugin = createPluginMock();

        handleDefaultCookieConsent(eventTarget, analytics, plugin);
        clearStorageSpy.mockClear();
        publishCookieUpdate(eventTarget, { '_swa_consent_enabled': 0 });

        expect(startShopwareAnalytics).not.toHaveBeenCalled();
        expect(plugin.setConsentActive).toHaveBeenLastCalledWith(false);
        expect(clearStorageSpy).toHaveBeenCalledTimes(1);
        expect(document.cookie).not.toContain('_swa_something');
        expect(document.cookie).toContain('wrong_prefix_swa_consent_enabled');
        expect(document.cookie).toContain('completely_different');
    });

    test('expires removed cookies on the root path like core does', () => {
        const eventTarget = new EventTarget();
        const cookieSetter = jest.spyOn(document, 'cookie', 'set');

        handleDefaultCookieConsent(eventTarget, new ShopwareAnalytics(), createPluginMock());
        publishCookieUpdate(eventTarget, { '_swa_consent_enabled': 0 });

        expect(cookieSetter).toHaveBeenCalledWith('_swa_something= ; expires = Thu, 01 Jan 1970 00:00:00 GMT;path=/');
    });

    test('does not start again when the cookie settings are saved with consent kept', () => {
        document.cookie = '_swa_consent_enabled=1; path=/';

        const eventTarget = new EventTarget();

        handleDefaultCookieConsent(eventTarget, new ShopwareAnalytics(), createPluginMock());
        publishCookieUpdate(eventTarget, { '_swa_consent_enabled': 1 });

        expect(startShopwareAnalytics).toHaveBeenCalledTimes(1);
    });
});
