export default class ZenFilterMorePlugin extends window.PluginBaseClass {

    static options = {
        containerSelector: '.is--zen-filter-limited',
        itemSelector: ':scope > .filter-panel-item',
        moreSelector: '.zen-filter-panel-more',
        toggleSelector: '.zen-filter-panel-more-toggle',
        labelSelector: '.zen-filter-panel-more-label',
        focusableSelector: 'button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])',
        collapsedClass: 'is--collapsed',
    };

    init() {
        const container = this.el.querySelector(this.options.containerSelector);
        if (!container) return;

        const limit = parseInt(container.dataset.zenFilterMoreLimit, 10);
        const items = container.querySelectorAll(this.options.itemSelector);
        const more = container.querySelector(this.options.moreSelector);

        if (!more || !Number.isFinite(limit) || items.length <= limit) return;

        more.hidden = false;

        // The filter panel content is moved into the mobile offcanvas and back via
        // innerHTML, which drops element listeners, so the click is delegated to
        // the persistent wrapper.
        this.el.addEventListener('click', this._onClick.bind(this));
    }

    /**
     * @param {MouseEvent} event
     */
    _onClick(event) {
        const toggle = event.target.closest(this.options.toggleSelector);
        if (!toggle || !this.el.contains(toggle)) return;

        const container = toggle.closest(this.options.containerSelector);
        if (!container) return;

        const expand = toggle.getAttribute('aria-expanded') !== 'true';

        container.classList.toggle(this.options.collapsedClass, !expand);
        toggle.setAttribute('aria-expanded', expand ? 'true' : 'false');

        const label = toggle.querySelector(this.options.labelSelector);
        if (label) {
            label.textContent = expand ? toggle.dataset.zenFilterLessLabel : toggle.dataset.zenFilterMoreLabel;
        }

        if (expand) {
            this._focusFirstRevealedItem(container);
        }

        this.$emitter.publish('onToggleFilterMore', { expanded: expand });
    }

    /**
     * Revealed filters are placed before the toggle in the DOM, so focus is moved
     * to the first of them to keep keyboard users from having to navigate back.
     *
     * @param {HTMLElement} container
     */
    _focusFirstRevealedItem(container) {
        const limit = parseInt(container.dataset.zenFilterMoreLimit, 10);
        const firstRevealed = container.querySelectorAll(this.options.itemSelector)[limit];
        if (!firstRevealed) return;

        const focusable = Array.from(firstRevealed.querySelectorAll(this.options.focusableSelector))
            .find(el => el.getClientRects().length > 0);

        focusable?.focus();
    }
}
