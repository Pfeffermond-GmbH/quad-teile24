export default class ZenHeaderHoverPlugin extends window.PluginBaseClass {

    static options = {
        hoverClass: 'js-header-hover',
        triggerSelector: [
            '.main-navigation-link',
            '.header-actions-btn',
        ].join(', ')
    };

    init() {
        this._registerEvents();
    }

    _registerEvents() {
        this.el.addEventListener('pointerover', this._onPointerOver.bind(this));
        this.el.addEventListener('pointerleave', this._onHeaderLeave.bind(this));
    }

    _isAllowed(node) {
        return !!node?.closest?.(this.options.triggerSelector);
    }

    _activate() {
        if (this._active) return;

        this._active = true;
        this.el.classList.add(this.options.hoverClass);
    }

    _deactivate() {
        if (!this._active) return;

        this._active = false;
        this.el.classList.remove(this.options.hoverClass);
    }

    _onPointerOver(e) {
        if (this._isAllowed(e.target)) this._activate();
    }

    _onHeaderLeave() {
        this._deactivate();
    }
}