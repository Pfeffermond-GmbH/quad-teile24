import startOnConsent from './start-on-consent.js';
import revokeConsent from './revoke-consent.js';

/**
 * @private
 */
export const COOKIE_ENABLED_NAME = '_swa_consent_enabled';

const COOKIE_CONFIGURATION_UPDATE = 'CookieConfiguration_Update';

/**
 * @private
 * @param {EventTarget} eventTarget
 * @param {ShopwareAnalytics} analytics
 * @param {ShopwareAnalyticsPlugin} plugin
 */
export default function handleDefaultCookieConsent(eventTarget, analytics, plugin) {
    if (!window.useDefaultCookieConsent) {
        return;
    }

    if (readCookie(COOKIE_ENABLED_NAME)) {
        startOnConsent(analytics, plugin);
    } else {
        revokeConsent(analytics, plugin);
    }

    eventTarget.addEventListener(COOKIE_CONFIGURATION_UPDATE, handleCookies.bind({ instance: analytics, plugin }));
}

/**
 * @private
 * @param {CustomEvent} cookieUpdateEvent
 */
function handleCookies(cookieUpdateEvent) {
    const updatedCookies = cookieUpdateEvent.detail;

    if (typeof updatedCookies !== 'object' || !Object.prototype.hasOwnProperty.call(updatedCookies, COOKIE_ENABLED_NAME)) {
        return;
    }

    if (updatedCookies[COOKIE_ENABLED_NAME]) {
        startOnConsent(this.instance, this.plugin);
    } else {
        revokeConsent(this.instance, this.plugin);
        removeCookies();
    }
}

/**
 * @private
 * @param {string} name
 * @returns {string|false}
 */
function readCookie(name) {
    const prefix = `${name}=`;
    const cookie = document.cookie
        .split(';')
        .map(entry => entry.replace(/^ +/, ''))
        .find(entry => entry.startsWith(prefix));

    return cookie === undefined ? false : cookie.substring(prefix.length);
}

/**
 * @private
 */
function removeCookies() {
    const allCookies = document.cookie.split(';');
    const cookieRegex = /^_swa_.*$/;

    allCookies.forEach(cookie => {
        const cookieName = cookie.split('=')[0].trim();
        if (!cookieName.match(cookieRegex)) {
            return;
        }

        document.cookie = `${cookieName}= ; expires = Thu, 01 Jan 1970 00:00:00 GMT;path=/`;
    });
}
