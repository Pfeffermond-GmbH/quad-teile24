import { jest } from '@jest/globals';

const startShopwareAnalytics = jest.fn();
jest.unstable_mockModule('./start-tracking.js', () => ({ default: startShopwareAnalytics }));

const { default: boot } = await import('./boot.js');

function createStorefrontWindow() {
    return Object.assign(new EventTarget(), {
        shopwareAnalytics: { trackingId: 'tracking-id', merchantConsent: true },
        _swaConsentGranted: true,
    });
}

describe('src/boot.js with the real consent handlers', () => {
    afterEach(() => {
        delete window.useDefaultCookieConsent;
        delete globalThis.Cookiebot;
        document.cookie = '_swa_consent_enabled= ; expires = Thu, 01 Jan 1970 00:00:00 GMT;path=/';
    });

    test('starts once for a returning Cookiebot visitor whose CookiebotOnAccept fires after boot', () => {
        window.useDefaultCookieConsent = false;
        globalThis.Cookiebot = { consent: { statistics: true } };
        const win = createStorefrontWindow();

        boot(win, new EventTarget());
        win.dispatchEvent(new CustomEvent('CookiebotOnAccept'));

        expect(startShopwareAnalytics).toHaveBeenCalledTimes(1);
    });

    test('starts once when the default cookie settings are saved again with consent kept', () => {
        window.useDefaultCookieConsent = true;
        document.cookie = '_swa_consent_enabled=1; path=/';
        const doc = new EventTarget();

        boot(createStorefrontWindow(), doc);
        doc.dispatchEvent(new CustomEvent('CookieConfiguration_Update', { detail: { _swa_consent_enabled: 1 } }));

        expect(startShopwareAnalytics).toHaveBeenCalledTimes(1);
    });
});
