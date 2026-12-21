import ElementLoadingIndicatorUtil from 'src/utility/loading-indicator/element-loading-indicator.util';
import ElementReplaceHelper from 'src/helper/element-replace.helper';

export default class ZenQuickviewVariantSwitchPlugin extends window.PluginBaseClass {

    static options = {
        elementId: '',
    };

    /**
     * Plugin initializer
     *
     * @returns {void}
     */
    init() {
        this._handleUpdateBuyWidget = this._handleUpdateBuyWidget.bind(this);

        this._registerEvents();
    }

    /**
     * register all needed events
     *
     * @private
     */
    _registerEvents() {
        document.$emitter.unsubscribe('updateBuyWidget.ZenQuickviewVariantSwitchPlugin', this._handleUpdateBuyWidget);
        document.$emitter.subscribe('updateBuyWidget.ZenQuickviewVariantSwitchPlugin', this._handleUpdateBuyWidget);
    }

    /**
     * Update buy widget after switching product variant
     *
     * @private
     */
    _handleUpdateBuyWidget(event) {
        if (!event.detail || this.options.elementId !== event.detail.elementId) {
            return;
        }

        ElementLoadingIndicatorUtil.create(this.el);

        fetch(event.detail.url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`Request failed with status ${response.status}`);
                }
                return response.text();
            })
            .then(response => {
                ElementReplaceHelper.replaceFromMarkup(response, `#${this.options.elementId}`, false);

                window.PluginManager.initializePlugins();

                this.$emitter.publish('onChange');
            })
            .catch(() => {
                // swallow – guaranteed loader removal happens in finally
            })
            .finally(() => {
                ElementLoadingIndicatorUtil.remove(this.el);
            });
    }
}
