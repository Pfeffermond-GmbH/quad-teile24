import ZenScrollUtil from '../../utility/zen-scroll.util';

/**
 * Opens an entry of the accordion cms element, as soon as the url hash points to it.
 * The collapse itself is handled by bootstrap via data attributes, this plugin only adds
 * the deep link support on page load, on hash changes and on clicks on anchor links.
 */
export default class ZenAccordionPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * selector of an accordion entry, its id is the anchor of the deep link
         */
        itemSelector: '.cms-accordion-item',

        /**
         * selector of the collapsible content of an entry
         */
        collapseSelector: '.accordion-collapse',

        /**
         * selector of the toggle button of an entry, it receives the focus after opening
         */
        buttonSelector: '.accordion-button',

        /**
         * needed to calculate the scroll offset if the sticky header is active
         */
        stickyHeaderSelector: '.header-main[data-zen-sticky-header]',

        /**
         * additional space between the sticky header and the entry
         */
        additionalOffset: 10,

        /**
         * delay before scrolling, so that the collapse animation of other entries
         * does not shift the position of the target anymore
         */
        scrollDelay: 400,
    };

    init() {
        this._onHashChange = this._onHashChange.bind(this);
        this._onDocumentClick = this._onDocumentClick.bind(this);

        this._registerEvents();
        this._openFromHash(window.location.hash, true);
    }

    _registerEvents() {
        window.addEventListener('hashchange', this._onHashChange);
        document.addEventListener('click', this._onDocumentClick);
    }

    _onHashChange() {
        this._openFromHash(window.location.hash, true);
    }

    /**
     * Anchor links inside the page are scrolled by ZenScrollToPlugin via pushState,
     * which does not fire a hashchange event, so the entry is opened on click.
     */
    _onDocumentClick(event) {
        const link = event.target.closest('a[href*="#"]');

        if (!link) return;

        const url = new URL(link.href, window.location.href);

        if (url.pathname !== window.location.pathname || url.search !== window.location.search) return;

        this._openFromHash(url.hash, false);
    }

    _openFromHash(hash, scroll) {
        const item = this._getItemByHash(hash);

        if (!item) return;

        const collapse = item.querySelector(this.options.collapseSelector);

        if (!collapse || !window.bootstrap?.Collapse) return;

        window.bootstrap.Collapse.getOrCreateInstance(collapse, { toggle: false }).show();

        if (scroll) {
            window.setTimeout(() => this._scrollTo(item), this.options.scrollDelay);
        }

        item.querySelector(this.options.buttonSelector)?.focus({ preventScroll: true });

        this.$emitter.publish('onOpenFromHash', { item });
    }

    _getItemByHash(hash) {
        if (!hash || hash.length < 2) return null;

        let id = hash.substring(1);

        try {
            id = decodeURIComponent(id);
        } catch (e) {
            return null;
        }

        const item = document.getElementById(id);

        if (!item || !this.el.contains(item) || !item.matches(this.options.itemSelector)) return null;

        return item;
    }

    _scrollTo(item) {
        ZenScrollUtil.scrollToElement(item, this.options.additionalOffset, this.options.stickyHeaderSelector);
    }
}
