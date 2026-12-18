import { readFileSync } from 'node:fs';

const SRC = 'https://storefront.example/v1/swag-analytics.js';
const INTEGRITY = 'sha256-47DEQpj8HBSa+/TImW+5JCeuQeRkm5NMpJWZG3hSuFU=';

const twig = readFileSync(new URL('../../../views/storefront/layout/meta.html.twig', import.meta.url), 'utf8');
const loader = twig.match(/\(function \(src, integrity\) \{[\s\S]*?\}\)\('\{\{ swagAnalyticsCdnUrl \}\}\/v1\/swag-analytics\.js', '\{\{ swagAnalyticsIntegrity \}\}'\);/)[0];

const runLoader = (integrity = '') => new Function(loader
    .replace('\'{{ swagAnalyticsCdnUrl }}/v1/swag-analytics.js\'', `'${SRC}'`)
    .replace('\'{{ swagAnalyticsIntegrity }}\'', `'${integrity}'`))();
const injectedScripts = () => [...document.head.querySelectorAll('script')].filter(script => script.src === SRC);
const dispatch = (target, name, detail) => target.dispatchEvent(new CustomEvent(name, { detail }));

describe('the consent loader in meta.html.twig', () => {
    const listeners = [];

    beforeEach(() => {
        [document, window].forEach(target => {
            const addEventListener = target.addEventListener.bind(target);
            target.addEventListener = (type, listener, options) => {
                listeners.push([target, type, listener]);
                addEventListener(type, listener, options);
            };
        });
        document.head.innerHTML = '';
        document.cookie = '_swa_consent_enabled=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';
        localStorage.clear();
        localStorage.setItem('_swa_userId', 'user');
        localStorage.setItem('_swa_anonymousId', 'anonymous');
        localStorage.setItem('other', 'kept');
        delete window._swaConsentGranted;
        delete window.useDefaultCookieConsent;
        delete window.Cookiebot;
        delete window.__cmp;
    });

    afterEach(() => {
        listeners.splice(0).forEach(([target, type, listener]) => target.removeEventListener(type, listener));
        delete document.addEventListener;
        delete window.addEventListener;
    });

    const expectGranted = () => {
        expect(injectedScripts()).toHaveLength(1);
        expect(injectedScripts()[0].async).toBe(true);
        expect(injectedScripts()[0].referrerPolicy).toBe('no-referrer');
        expect(window._swaConsentGranted).toBe(true);
    };

    const expectGrantedWithoutIntegrity = () => {
        expectGranted();
        expect(injectedScripts()[0].hasAttribute('integrity')).toBe(false);
        expect(injectedScripts()[0].getAttribute('crossorigin')).toBeNull();
    };

    const expectRevoked = () => {
        expect(injectedScripts()).toHaveLength(0);
        expect(window._swaConsentGranted).toBe(false);
        expect(localStorage.getItem('_swa_userId')).toBeNull();
        expect(localStorage.getItem('_swa_anonymousId')).toBeNull();
        expect(localStorage.getItem('other')).toBe('kept');
    };

    describe('with Shopware\'s default cookie consent', () => {
        beforeEach(() => {
            window.useDefaultCookieConsent = true;
        });

        test('loads the script for a visitor who already consented', () => {
            document.cookie = '_swa_consent_enabled=1; path=/';

            runLoader();

            expectGranted();
        });

        test('requests nothing and purges without consent', () => {
            runLoader();

            expectRevoked();
        });

        test('loads the script once the visitor consents', () => {
            runLoader();

            dispatch(document, 'CookieConfiguration_Update', { _swa_consent_enabled: true });
            dispatch(document, 'CookieConfiguration_Update', { _swa_consent_enabled: true });

            expectGranted();
        });

        test('ignores updates of other cookies', () => {
            document.cookie = '_swa_consent_enabled=1; path=/';
            runLoader();

            dispatch(document, 'CookieConfiguration_Update', { other: false });

            expectGranted();
        });

        test('ignores the events of other consent tools', () => {
            runLoader();

            dispatch(document, 'sw-analytics-consent', { consent: true });

            expectRevoked();
        });
    });

    describe('with another consent tool', () => {
        test('requests nothing before a consent signal', () => {
            runLoader();

            expect(injectedScripts()).toHaveLength(0);
            expect(window._swaConsentGranted).toBeUndefined();
        });

        test.each([
            [true, expectGranted],
            [false, expectRevoked],
        ])('follows the generic sw-analytics-consent event (consent: %s)', (consent, expectation) => {
            runLoader();

            dispatch(document, 'sw-analytics-consent', { consent });

            expectation();
        });

        test.each([
            [true, expectGranted],
            [false, expectRevoked],
        ])('follows the Usercentrics window event (consent: %s)', (consent, expectation) => {
            runLoader();

            dispatch(window, 'Shopware Analytics', { event: 'consent_status', 'Shopware Analytics': consent });

            expectation();
        });

        test('ignores other Usercentrics events', () => {
            runLoader();

            dispatch(window, 'Shopware Analytics', { event: 'other' });

            expect(injectedScripts()).toHaveLength(0);
        });

        test.each([
            [true, expectGranted],
            [false, expectRevoked],
        ])('follows CookiebotOnAccept (statistics: %s)', (statistics, expectation) => {
            runLoader();
            window.Cookiebot = { consent: { statistics } };

            dispatch(window, 'CookiebotOnAccept');

            expectation();
        });

        test('purges on CookiebotOnDecline', () => {
            runLoader();

            dispatch(window, 'CookiebotOnDecline');

            expectRevoked();
        });

        test('loads the script when Cookiebot already holds the consent', () => {
            window.Cookiebot = { consented: true, consent: { statistics: true } };

            runLoader();

            expectGranted();
        });

        test.each([
            [{ vendorsList: [{ id: 's123', name: 'Shopware Analytics' }], vendorConsents: { s123: true } }, expectGranted],
            [{ vendorsList: [{ id: 's123', name: 'Shopware Analytics' }], vendorConsents: { s123: false } }, expectRevoked],
            [{ vendorsList: [{ id: 's9', name: 'Other' }], vendorConsents: { s9: true } }, expectRevoked],
            [{}, expectRevoked],
        ])('follows the consentmanager consent of the Shopware Analytics vendor (%j)', (cmpData, expectation) => {
            let onConsent;
            window.__cmp = (command, args) => {
                if (command === 'addEventListener') {
                    onConsent = args[1];
                }

                return cmpData;
            };

            runLoader();
            onConsent();

            expectation();
        });

        test('picks up a consentmanager stub that only exists once the document is parsed', () => {
            let onConsent;
            runLoader();
            window.__cmp = (command, args) => {
                if (command === 'addEventListener') {
                    onConsent = args[1];
                }

                return { vendorsList: [{ id: 's123', name: 'Shopware Analytics' }], vendorConsents: { s123: true } };
            };

            document.dispatchEvent(new Event('DOMContentLoaded'));
            onConsent();

            expectGranted();
        });
    });

    describe('pinned to a release', () => {
        afterEach(() => {
            delete document.head.appendChild;
        });

        test('loads the script with its integrity in CORS mode', () => {
            const appended = [];
            const appendChild = document.head.appendChild.bind(document.head);
            document.head.appendChild = (node) => {
                appended.push({ integrity: node.getAttribute('integrity'), crossOrigin: node.getAttribute('crossorigin') });

                return appendChild(node);
            };
            document.cookie = '_swa_consent_enabled=1; path=/';
            window.useDefaultCookieConsent = true;

            runLoader(INTEGRITY);

            expectGranted();
            expect(appended).toEqual([{ integrity: INTEGRITY, crossOrigin: 'anonymous' }]);
        });

        test('loads the pinned script only once', () => {
            runLoader(INTEGRITY);

            dispatch(document, 'sw-analytics-consent', { consent: true });
            dispatch(document, 'sw-analytics-consent', { consent: true });

            expectGranted();
            expect(injectedScripts()[0].getAttribute('integrity')).toBe(INTEGRITY);
        });

        test('loads the script without integrity or CORS mode when none is pinned', () => {
            runLoader();

            dispatch(document, 'sw-analytics-consent', { consent: true });

            expectGrantedWithoutIntegrity();
        });
    });
});
