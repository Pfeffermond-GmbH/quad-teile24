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
        this._registerEvents();
    }

    /**
     * register all needed events
     *
     * @private
     */
    _registerEvents() {
        document.$emitter.subscribe('updateBuyWidget', this._handleUpdateBuyWidget.bind(this));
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
            header: { 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then(response => response.text())
            .then(response => {
                ElementReplaceHelper.replaceFromMarkup(response, `#${this.options.elementId}`, false);
                ElementLoadingIndicatorUtil.remove(this.el);

                window.PluginManager.initializePlugins();

                this.$emitter.publish('onChange');
            });
    }
}
