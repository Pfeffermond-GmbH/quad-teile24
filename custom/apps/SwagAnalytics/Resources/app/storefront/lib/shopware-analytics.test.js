import { jest } from '@jest/globals';
import ShopwareAnalytics, { normalizeLocale, referrerOrigin } from '../lib/shopware-analytics.js'
import { ANONYMOUS_ID } from './constants.js';
import {
    ResetEvent,
    IdentifyEvent,
    PageEvent,
    TrackEvent,
    EVENTS,
} from './events.js';

describe('lib/shopware-analytics.js', () => {
    afterEach(() => {
        jest.useRealTimers();
        window.history.replaceState({}, '', '/');
    });

    it('has a config', () => {
        const config = { debug: true, app: 'storefront' };
        const analytics = new ShopwareAnalytics(config);
        expect(analytics.config).toEqual(config);
    });

    it('does not fail if there is no screen', () => {
        const analytics = new ShopwareAnalytics();
        jest.spyOn(globalThis, 'screen', 'get').mockReturnValue(undefined);
        expect(analytics.screen).toEqual({});
    })

    describe('referrerOrigin', () => {
        it.each([
            ['', ''],
            ['not a url', ''],
            ['https://google.com/search?q=secret-search-term&reset_token=leaked', 'https://google.com'],
            ['https://shop.example.com/checkout/finish?email=leak@x.com#frag', 'https://shop.example.com'],
            ['https://host:8443/a/b?c=d', 'https://host:8443'],
        ])('reduces %s to its origin %s', (input, expected) => {
            expect(referrerOrigin(input)).toBe(expected);
        });
    })

    describe('getPage data minimization', () => {
        it('never exposes the full url or query string, only the pathname', () => {
            // pushState updates location.pathname/search/href without needing to mock the
            // non-configurable window.location object.
            window.history.pushState({}, '', '/checkout/finish?email=leak@x.com&order=12345#frag');
            document.title = 'Finish';

            const page = new ShopwareAnalytics().getPage();

            expect(page.path).toBe('/checkout/finish');
            expect(page.title).toBe('Finish');
            expect(page.url).toBeUndefined();
            expect(page.search).toBeUndefined();

            const serialized = JSON.stringify(page);
            expect(serialized).not.toContain('leak@x.com');
            expect(serialized).not.toContain('12345');
            expect(serialized).not.toContain('#frag');
        });
    })

    it('creates an anonymousId if not set', () => {
        const expectedAnonymousId = 'foobar1234'
        const analytics = new ShopwareAnalytics();
        const storage = {
            getItem: jest.fn()
                .mockReturnValueOnce(null)
                .mockReturnValue(JSON.stringify(expectedAnonymousId)),
            setItem: jest.fn(),
        };
        analytics._storage = storage;

        jest.spyOn(globalThis.crypto, 'randomUUID').mockReturnValue(expectedAnonymousId);
        const anonymousId = analytics.anonymousId;

        expect(anonymousId).toEqual(expectedAnonymousId);
        expect(storage.setItem).toHaveBeenCalledWith(ANONYMOUS_ID, JSON.stringify(expectedAnonymousId));
    });

    it('installs a plugin', () => {
        const analytics = new ShopwareAnalytics();
        const plugin = {
            install: jest.fn(),
        };
        analytics.use(plugin);
        expect(plugin.install).toHaveBeenCalledWith(analytics);
    });

    it('sets user on identify and resets on reset', () => {
        jest.useFakeTimers();

        const analytics = new ShopwareAnalytics();
        const userBeforeIdentify = analytics.user;
        const emptyUser = {
            id: null,
            traits: null,
        }
        expect(userBeforeIdentify).toEqual(emptyUser);

        const user = {
            id: '1234',
            traits: { email: 'foo@bar.baz' },
        };

        analytics.identify(user.id, user.traits);
        const userAfterIdentify = analytics.user;
        expect(userAfterIdentify).toEqual(user);

        analytics.reset();
        jest.runAllTimers();

        const userAfterReset = analytics.user;
        expect(userAfterReset).toEqual(emptyUser);

        jest.useRealTimers();
    })

    describe('normalizeLocale', () => {
        it.each([['de-de', 'de-DE'], [' FR ', 'fr']])('canonicalizes %p to %p', (input, expected) => {
            expect(normalizeLocale(input)).toBe(expected);
        });

        it.each(['de', 'gsw', 'es-419', 'sr-Latn', 'en-GB-oxendict'])(
            'preserves the language and any supplied region, script or variant in %p',
            (tag) => expect(normalizeLocale(tag)).toBe(tag),
        );

        it.each([
            ['de;q=0.9', 'de'],
            ['de;q=1.5', 'de'],
            ['de;q=0.9999', 'de'],
            ['de-DE; q=0.9', 'de-DE'],
            ['de-de;q=1.5', 'de-DE'],
        ])('ignores the preference weight in %p and reports %p', (input, expected) => {
            expect(normalizeLocale(input)).toBe(expected);
        });

        it.each([
            ['en-US@posix', 'en-US-u-va-posix'],
            ['de-de@POSIX', 'de-DE-u-va-posix'],
            ['fr-FR@posix;q=0.9', 'fr-FR-u-va-posix'],
            ['de-DE-u-va-posix', 'de-DE-u-va-posix'],
            ['de-u-ca-gregory@posix', 'de-u-ca-gregory-va-posix'],
            ['de-x-shop@posix', 'de-u-va-posix-x-shop'],
            ['invalid locale@posix', 'und'],
        ])('normalizes the POSIX locale %p to %p', (input, expected) => {
            expect(normalizeLocale(input)).toBe(expected);
        });

        it.each(['de,fr;q=0.9', 'de;q=1.5,fr'])(
            'returns the undetermined language tag for a language list (%p)',
            (input) => expect(normalizeLocale(input)).toBe('und'),
        );

        it.each(['', undefined])('returns the undetermined language tag for missing input (%p)', (input) => {
            expect(normalizeLocale(input)).toBe('und');
        });
    });

    describe('emitting and subscribing to events', () => {
        it.each([['de-de', 'de-DE'], ['invalid locale', 'und']])(
            'emits a page event for browser language %p with locale %p', (language, expected) => {
                jest.spyOn(navigator, 'language', 'get').mockReturnValue(language);
                jest.useFakeTimers();
                const analytics = new ShopwareAnalytics();
                const subscriber = jest.fn();
                analytics.subscribe(EVENTS.page, subscriber);

                analytics.page('category', 'name', {});
                jest.runAllTimers();

                expect(subscriber.mock.lastCall[0].payload.context.locale).toBe(expected);
            },
        );

        it.each([
            ['', null],
            ['?utm_medium=email', null],
            ['?utm_source=newsletter', null],
            ['?unrelated=value', null],
            ['?utm_source=old&utm_source=new%20source&utm_medium=&utm_campaign=spring&utm_term=shoes&utm_content=link&utm_custom=extra&other=ignored', {
                source: 'new source', medium: '', campaign: 'spring', term: 'shoes', content: 'link', custom: 'extra',
            }],
        ])('collects UTM parameters in page events for %s', (search, utm) => {
            window.history.replaceState({}, '', `/${search}`);
            const subscriber = jest.fn();
            const analytics = new ShopwareAnalytics();
            analytics.subscribe(EVENTS.page, subscriber);
            jest.useFakeTimers();

            analytics.page('category', 'name', { foo: 'bar' });
            jest.runAllTimers();

            expect(subscriber.mock.lastCall[0].payload.properties).toEqual({ foo: 'bar', utm });
        });

        it('subscribes to the identify event', () => {
            const subscriber = jest.fn();
            const analytics = new ShopwareAnalytics();
            analytics.subscribe(EVENTS.identify, subscriber);

            jest.useFakeTimers();
            analytics.identify('userId', { email: 'foo@bar.baz' });
            jest.runAllTimers();
            expect(subscriber).toHaveBeenCalled();
            expect(subscriber.mock.lastCall[0]).toBeInstanceOf(IdentifyEvent);
        });

        it('subscribes to the reset event', () => {
            const subscriber = jest.fn();
            const analytics = new ShopwareAnalytics();
            analytics.subscribe(EVENTS.reset, subscriber);

            jest.useFakeTimers();
            analytics.reset();
            jest.runAllTimers();
            expect(subscriber).toHaveBeenCalled();
            expect(subscriber.mock.lastCall[0]).toBeInstanceOf(ResetEvent);
        });

        it('subscribes to the page event', () => {
            const subscriber = jest.fn();
            const analytics = new ShopwareAnalytics();
            analytics.subscribe(EVENTS.page, subscriber);

            jest.useFakeTimers();
            analytics.page('category', 'name', { foo: 'bar' });
            jest.runAllTimers();
            expect(subscriber).toHaveBeenCalled();
            expect(subscriber.mock.lastCall[0]).toBeInstanceOf(PageEvent);
        });

        it('subscribes to the track event', () => {
            const subscriber = jest.fn();
            const analytics = new ShopwareAnalytics();
            analytics.subscribe(EVENTS.track, subscriber);

            jest.useFakeTimers();
            analytics.track('event', { foo: 'bar' });
            jest.runAllTimers();
            expect(subscriber).toHaveBeenCalled();
            expect(subscriber.mock.lastCall[0]).toBeInstanceOf(TrackEvent);
        });
    });
});
