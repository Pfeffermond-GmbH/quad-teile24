import DomAccessHelper from 'src/helper/dom-access.helper';
import StringHelper from 'src/helper/string.helper';
import {COOKIE_CONFIGURATION_UPDATE} from 'src/plugin/cookie/cookie-configuration.plugin';
import CookieStorageHelper from 'src/helper/storage/cookie-storage.helper';

export default class BaseExtendedAnalyticsPlugin extends window.PluginBaseClass {
    static options = {
        cookieSuffix: "-enabled",
    };

    init(settings) {
        this.settings = settings;
        let promise = new Promise((res, rej) => {
            this.resolve = res;
        });
        if (!this.cookieName) {
            this.cookieName = StringHelper.toDashCase(this._pluginName) + this.options.cookieSuffix;
        }
        this.handleCookieChangeEvent();
        this.controllerName = window.controllerName;
        this.actionName = window.actionName;
        this.events = [];
        if (CookieStorageHelper.getItem(this.cookieName) || window.ovrMultiTrackerPrivacyMode === 1) {
            this.startTracker();
        }
        if (this.settings && this.settings.googleConsentMode) {
            this.loadTrackingScript();
        }
        return promise;
    }

    loadTrackingScript() {
        if (this.settings && this.settings.gtag) {
            this.initGtag();
        }
        let active = DomAccessHelper.querySelector(document, 'script[data-' + StringHelper.toDashCase(this._pluginName) + '-active]', false);
        if (active) {
            return;
        }

        if (window.ovrMultiTrackerDebugMode) {
            console.log("Starting tracker " + this._pluginName);
        }

        let clone = this._cloneScript(this.el);
        clone.dataset[StringHelper.lcFirst(this._pluginName) + 'Active'] = '1';
        let additionalScripts = DomAccessHelper.querySelectorAll(document, 'script[data-extended-analytics="' + StringHelper.toDashCase(this._pluginName) + '"]', false);
        if (additionalScripts) {
            additionalScripts.forEach(script => this._cloneScript(script));
        }
    }

    startTracker() {
        this.loadTrackingScript();
        this.resolve();
    }

    initGtag() {
        let gtag = DomAccessHelper.querySelector(document, 'script[data-gtag-active]', false);
        if (gtag) {
            return;
        }
        let gtagTemplate = DomAccessHelper.querySelector(document, 'script[data-gtag]');
        gtag = this._cloneScript(gtagTemplate);
        gtag.dataset.gtagActive = '1';
    }

    _cloneScript(el) {
        let clone = document.createElement("script");
        if (el.src) {
            clone.src = el.src;
            clone.async = true;
        } else {
            clone.innerHTML = el.innerHTML;
        }
        clone.type = "text/javascript";

        // disable automatic blocking for cookie consent
        if (window.ovrMultiTrackerPrivacyMode === 2) {
            clone.dataset.cmpAb = '2';
        }
        document.body.appendChild(clone);
        return clone;
    }

    handleCookieChangeEvent() {
        document.$emitter.subscribe(COOKIE_CONFIGURATION_UPDATE, this.handleCookies.bind(this));
        document.$emitter.subscribe('ovr-' + COOKIE_CONFIGURATION_UPDATE, this.handleCookies.bind(this));
    }

    handleCookies(cookieUpdateEvent) {
        const updatedCookies = cookieUpdateEvent.detail;

        if (!Object.prototype.hasOwnProperty.call(updatedCookies, this.cookieName)) {
            this.disableEvents();
            return;
        }

        if (!updatedCookies[this.cookieName]) {
            this.disableEvents();
            return;
        }

        this.enableEvents();
        this.startTracker();
    }

    registerEvent(event) {
        this.events.push(new event());
    }

    handleEvents() {
        this.events.forEach(event => {
            if (!event.supports(this.controllerName, this.actionName)) {
                return;
            }
            event.execute();
        });
    }

    disableEvents() {
        // never disable if permanent mode is on
        if (window.ovrMultiTrackerPrivacyMode === 1 || (this.settings && this.settings.googleConsentMode)) {
            return;
        }
        this.events.forEach(event => event.disable());
    }

    enableEvents() {
        this.events.forEach(event => event.enable());
    }
}
