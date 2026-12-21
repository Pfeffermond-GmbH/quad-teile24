export default class ZenOffCanvasCookieConfigurationReinitPlugin extends window.PluginBaseClass {

    static options = {
        /**
         * offcanvas menu selector
         *
         * @type {String}
         */
        offcanvasMenuSelector: '[data-off-canvas-menu]',

        /**
         * cookie permission container selector
         *
         * @type {String}
         */
        cookieConfigurationSelector: '[data-cookie-permission]'

    };

    init() {
        this._registerEvents();
    }

    /**
     * Register events to the openMenu event of the OffCanvasMenu Plugin
     * @private
     */
    _registerEvents() {
        const opts = this.options;

        // ... get plugin instance
        const offcanvasMenu = document.querySelector(opts.offcanvasMenuSelector);
        if (offcanvasMenu) {
            this._offcanvasMenuPlugin = window.PluginManager.getPluginInstanceFromElement(offcanvasMenu, 'OffCanvasMenu');
        }

        if (this._offcanvasMenuPlugin) {
            this._offcanvasMenuPlugin.$emitter.subscribe('openMenu.ZenOffCanvasCookieConfigurationReinitPlugin', this._initializeCookieConfiguration.bind(this));
        }
    }

    /**
     * ... triggers the _registerEvents method of the CookieConfiguration Plugin
     * this is needed to reinitialize the event listeners for /cookie/offcanvas
     * links on the offcanvas menu plugin
     *
     * @private
     */
    _initializeCookieConfiguration() {
        const opts = this.options;

        // ... get plugin instance
        const cookieConfiguration = document.querySelector(opts.cookieConfigurationSelector);
        if (cookieConfiguration) {
            this._cookieConfigurationPlugin = window.PluginManager.getPluginInstanceFromElement(cookieConfiguration, 'CookieConfiguration');
        }

        if (this._cookieConfigurationPlugin) {
            this._cookieConfigurationPlugin._registerEvents();
        }
    }
}
