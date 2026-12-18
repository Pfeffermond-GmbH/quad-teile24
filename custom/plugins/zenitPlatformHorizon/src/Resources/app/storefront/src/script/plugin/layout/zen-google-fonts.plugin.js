import { COOKIE_CONFIGURATION_UPDATE } from 'src/plugin/cookie/cookie-configuration.plugin';
import CookieStorage from 'src/helper/storage/cookie-storage.helper';

export default class ZenGoogleFontsPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * checks the googleFontsCookie configuration
         */
        checkCookie: false,

        /**
         * Name of the cookie
         */
        cookieName: 'zen_google_fonts',

        /**
         * WebfontsLoader Url
         */
        webfontLoaderUrl: '',

        /**
         * defined base fonts from theme configuration
         */
        zenthemeFontFamilyBase: '',

        /**
         * defined headline fonts from theme configuration
         */
        zenthemeFontFamilyHeadline: '',

        /**
         * fontDisplay Type
         */
        fontDisplay: '&display=swap'
    };

    init() {
        this.zenthemeFonts = [];
        this.zenthemeFontFamilyBase = this.options.zenthemeFontFamilyBase;
        this.zenthemeFontFamilyHeadline = this.options.zenthemeFontFamilyHeadline;

        if (this.options.checkCookie) {
            this.handleCookieChangeEvent();

            if (!CookieStorage.getItem(this.options.cookieName)) {
                return;
            }
        }

        this.loadFonts();
    }

    handleCookieChangeEvent() {
        document.$emitter.subscribe(COOKIE_CONFIGURATION_UPDATE, this.handleCookies.bind(this));
    }

    handleCookies(updatedCookies) {
        if (typeof updatedCookies.detail[this.options.cookieName] !== 'undefined') {
            let isAllowed = updatedCookies.detail[this.options.cookieName] === true;
            if (isAllowed) {
                this.loadFonts();
            }
        }

        this.$emitter.publish('handleCookies');
    }

    loadFonts() {
        // ... create and insert script
        const wf = document.createElement('script');
        const script = document.scripts[0];
        wf.src = this.options.webfontLoaderUrl;
        wf.async = true;
        script.parentNode.insertBefore(wf, script);

        // ... create WebFontConfig
        if (this.zenthemeFontFamilyBase) {
            this.zenthemeFonts.push(this.zenthemeFontFamilyBase.replace('&amp;', '&'));
        }

        if (this.zenthemeFontFamilyHeadline) {
            this.zenthemeFonts.push(this.zenthemeFontFamilyHeadline.replace('&amp;', '&'));
        }

        this.zenthemeFonts.push( this.options.fontDisplay.replace('&amp;','&') );

        window.WebFontConfig = {
            google: {
                families: this.zenthemeFonts,
                timeout: 2000,
            },
            active: () => {
                this.$emitter.publish('webfontsloaded');
            },
        };

        this.$emitter.publish('loadFonts');
    }
}
