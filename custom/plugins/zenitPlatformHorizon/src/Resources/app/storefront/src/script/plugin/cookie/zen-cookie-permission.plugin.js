export default class ZenCookiePermissionPlugin extends window.PluginBaseClass {

    static options = {};

    init() {
        this._cookiePermissionPlugin = window.PluginManager.getPluginInstanceFromElement(this.el, 'CookiePermission');

        this._resetBodyPadding();
        this._registerEvents();
    }

    /**
     * Registers the necessary main event
     *
     * @private
     */
    _registerEvents() {
        if (this._cookiePermissionPlugin) {
            this._cookiePermissionPlugin.$emitter.subscribe('setBodyPadding.ZenCookiePermissionPlugin', this._resetBodyPadding.bind(this));
            this._cookiePermissionPlugin.$emitter.subscribe('removeBodyPadding.ZenCookiePermissionPlugin', this._removeBodyPadding.bind(this));
        }
    }

    /**
     * Adds cookie bar height as padding-bottom on body
     */
    _resetBodyPadding() {
        if (window.zenCookieBannerStyle !== 'default') {
            document.body.style.paddingBottom = null;

            this.$emitter.publish('resetBodyPadding');
        }
    }

    /**
     * Removes padding-bottom from body
     */
    _removeBodyPadding() {
        document.body.style.paddingBottom = null;
    }
}
