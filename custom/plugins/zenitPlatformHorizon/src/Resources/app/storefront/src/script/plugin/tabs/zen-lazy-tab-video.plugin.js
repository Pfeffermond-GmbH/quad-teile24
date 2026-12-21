// Defers loading a product-detail video until its tab is shown to improve performance and prevent loading low quality thumbnails
export default class ZenLazyTabVideoPlugin extends window.PluginBaseClass {

    static options = {
        iframeSrcAttribute: 'data-zen-lazy-tab-iframe-src',
        gdprTriggerAttribute: 'data-zen-lazy-tab-gdpr-video',
        gdprAttribute: 'data-cms-gdpr-video-element',
    };

    init() {
        const pane = this.el.closest('.tab-pane');

        // no surrounding tab-pane, or already rendered (e.g. the active tab on load, or the
        // "linear" tabs mode, which shows every pane via CSS regardless of the .active class)
        if (!pane || pane.offsetParent !== null) {
            this._activate();
            return;
        }

        this._onShown = this._onShown.bind(this);
        this._pane = pane;
        // shown.bs.tab: default tabs mode. shown.bs.collapse: accordion mode, where
        // ZenContentAccordion turns each pane itself into the collapse element.
        document.addEventListener('shown.bs.tab', this._onShown);
        document.addEventListener('shown.bs.collapse', this._onShown);
    }

    /**
     * @param {Event} event
     * @private
     */
    _onShown(event) {
        const targetSelector = event.target.getAttribute && event.target.getAttribute('href');
        const isMatchingPane = event.target === this._pane || (targetSelector && this._pane.matches(targetSelector));

        if (isMatchingPane) {
            document.removeEventListener('shown.bs.tab', this._onShown);
            document.removeEventListener('shown.bs.collapse', this._onShown);
            this._activate();
        }
    }

    /**
     * @private
     */
    _activate() {
        const opts = this.options;
        const src = this.el.getAttribute(opts.iframeSrcAttribute);

        if (src) {
            this.el.setAttribute('src', src);
            return;
        }

        if (this.el.hasAttribute(opts.gdprTriggerAttribute)) {
            this.el.setAttribute(opts.gdprAttribute, 'true');
            window.PluginManager.initializePlugin('CmsGdprVideoElement', this.el);
        }
    }
}
