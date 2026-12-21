/**
 * Bootstrap tooltip that is dismissible with Esc and hoverable (WCAG 1.4.13).
 * Title, placement etc. are read from the element's `data-bs-*` attributes.
 */
export default class ZenTooltipPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * Delay in ms before the tooltip hides, so the pointer can move from the trigger onto the tooltip
         *
         * @type {Number}
         */
        hideDelay: 100,

        /**
         * Class of the tooltip element
         *
         * @type {String}
         */
        tooltipClass: 'zen-tooltip',
    };

    init() {
        this._hideTimeout = null;
        this._isTriggerHovered = false;
        this._isTipHovered = false;

        this._tooltip = new bootstrap.Tooltip(this.el, {
            trigger: 'manual',
            customClass: this.options.tooltipClass,
        });

        this._onKeydown = this._onKeydown.bind(this);
        this._onTipEnter = this._onTipEnter.bind(this);
        this._onTipLeave = this._onTipLeave.bind(this);

        this._registerEvents();
    }

    _registerEvents() {
        this.el.addEventListener('mouseenter', this._onTriggerEnter.bind(this));
        this.el.addEventListener('mouseleave', this._onTriggerLeave.bind(this));
        this.el.addEventListener('focusin', this._show.bind(this));
        this.el.addEventListener('focusout', this._scheduleHide.bind(this));
        this.el.addEventListener('click', this._hide.bind(this));
        this.el.addEventListener('inserted.bs.tooltip', this._onInserted.bind(this));
    }

    _onTriggerEnter() {
        this._isTriggerHovered = true;
        this._show();
    }

    _onTriggerLeave() {
        this._isTriggerHovered = false;
        this._scheduleHide();
    }

    /**
     * Keeps the tooltip open while the pointer is on it (WCAG 1.4.13 "hoverable")
     */
    _onInserted() {
        const tip = document.getElementById(this.el.getAttribute('aria-describedby'));
        if (!tip) return;

        tip.addEventListener('mouseenter', this._onTipEnter);
        tip.addEventListener('mouseleave', this._onTipLeave);
    }

    _onTipEnter() {
        this._isTipHovered = true;
        clearTimeout(this._hideTimeout);
    }

    _onTipLeave() {
        this._isTipHovered = false;
        this._scheduleHide();
    }

    /**
     * Closes the tooltip without moving pointer or focus (WCAG 1.4.13 "dismissible")
     *
     * @param {KeyboardEvent} event
     */
    _onKeydown(event) {
        if (event.key !== 'Escape') return;

        this._hide();
    }

    _show() {
        clearTimeout(this._hideTimeout);

        this._tooltip.show();
        document.addEventListener('keydown', this._onKeydown);
    }

    _scheduleHide() {
        clearTimeout(this._hideTimeout);

        this._hideTimeout = setTimeout(() => {
            if (this._isTriggerHovered || this._isTipHovered || this.el === document.activeElement) return;

            this._hide();
        }, this.options.hideDelay);
    }

    _hide() {
        clearTimeout(this._hideTimeout);
        this._isTipHovered = false;

        this._tooltip.hide();
        document.removeEventListener('keydown', this._onKeydown);
    }
}
