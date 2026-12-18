/**
 * This plugin adds a class to the body element, when
 * quickview modal is loading. That prevents the ugly
 * loading of the quick view modal width because of the
 * delay of setting the data-modal-class in aja-modal.plugin.js.
 */
export default class ZenQuickviewModalPlugin extends window.PluginBaseClass {

    static options = {
        quickviewModalClass: 'quickview-modal-loading',
        gallerySliderSelector: '.quickview-modal [data-gallery-slider]',
        quickviewToggleFocusIdAttribute: 'data-zen-focus-id',
        quickviewToggleFocusStateName: 'zen-quickview-toggle-focus-entrypoint'
    };

    /**
     * Plugin initializer
     *
     * @returns {void}
     */
    init() {
        this._quickviewModalPlugin = window.PluginManager.getPluginInstanceFromElement(this.el, "AjaxModal");
        this._registerEvents();
    }

    /**
     * register all needed events
     *
     * @private
     */
    _registerEvents() {
        this.el.addEventListener('click', this._onClickQuickviewToggle.bind(this));
    }

    _onClickQuickviewToggle() {
        const opts = this.options;
        document.body.classList.add(opts.quickviewModalClass);

        if (this._quickviewModalPlugin) {
            this._quickviewModalPlugin.$emitter.subscribe('ajaxModalOpen', (event) => {
                this._onQuickviewModalShow(event.detail);
            });
        }
    }

    _onQuickviewModalShow({modal}) {
        const opts = this.options;
        document.body.classList.remove(opts.quickviewModalClass);

        this._registerFocusControl(modal);

        if (this._quickviewModalPlugin) {
            this._quickviewModalPlugin.$emitter.unsubscribe('ajaxModalOpen', this._onQuickviewModalShow.bind(this));
        }

        // ... have to refresh the thumbnails-slider
        const gallerySlider = modal.querySelector(opts.gallerySliderSelector);

        if (!gallerySlider) return;

        this._gallerySliderPlugin = window.PluginManager.getPluginInstanceFromElement(gallerySlider, "GallerySlider");

        if (this._gallerySliderPlugin._thumbnailSlider && typeof this._gallerySliderPlugin._thumbnailSlider.refresh === 'function') {
            try {
                this._gallerySliderPlugin._thumbnailSlider.refresh();
            } catch {
                // don't handle
            }
        }
    }

    _registerFocusControl(modal) {
        const focusId = this.el.getAttribute('data-zen-focus-id');

        const focusStateSelector = `[${this.options.quickviewToggleFocusIdAttribute}="${focusId}"]`;
        window.focusHandler.saveFocusState(this.options.quickviewToggleFocusStateName, focusStateSelector);

        modal?.addEventListener('hidden.bs.modal', this._restoreFocusAfterClose.bind(this));
        document.addEventListener('onCloseOffcanvas', this._restoreFocusAfterClose.bind(this));
    }

    _restoreFocusAfterClose(event) {
        event.preventDefault();

        window.focusHandler.resumeFocusState(this.options.quickviewToggleFocusStateName);
    }
}
