import ViewportDetection from 'src/helper/viewport-detection.helper';
import OffCanvas from 'src/plugin/offcanvas/offcanvas.plugin';
import ZenScrollUtil from '../../utility/zen-scroll.util';

export default class ZenContentScrollerPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * Sticky Header selector
         * ... needed to check if sticky header is active
         */
        stickyHeaderSelector: '.header-main[data-zen-sticky-header]',

        /**
         * selector for the tabs
         */
        tabSelector: 'a[data-bs-toggle="tab"]',

        /**
         * should there be headlines?
         */
        headlines: false,

        /**
         * option from theme configuration
         */
        hasDescriptionTitle: true,

        /**
         * how much px the scrolling should be offset
         */
        scrollOffset: 100,

        /**
         * string of allowed viewports
         * array would be merged, but default value should be overwritten
         */
        viewports: '["LG", "XL", "XXL"]',

        /**
         * Element type used for the generated headline.
         * In most cases, the content already contains its own heading,
         * so a `div` is used by default to avoid invalid or redundant heading markup.
         * This value can be overridden in Twig, for example to use `h2` or `h3`.
         */
        elementType: 'div'
    };

    init() {
        const opts = this.options;
        this._productDetailTabs = this.el.querySelectorAll(this.options.tabSelector);

        if (this._productDetailTabs.length === 0) return;

        this.onClick = this._onClick.bind(this);

        this._allowedViewports = Array.isArray(opts.viewports) ? opts.viewports : JSON.parse(opts.viewports || "[]");

        this._onViewportHasChanged();
        this._registerEvents();
    }

    /**
     * Register events to handle viewport resizing
     * @private
     */
    _registerEvents() {
        document.addEventListener("Viewport/hasChanged", this._onViewportHasChanged.bind(this));
    }

    _registerClickEvents() {
        this._productDetailTabs.forEach((tab) => {
            // prevent default behaviour of bootstrap offcanvas tabs with capture
            tab.addEventListener('click', this.onClick, { capture: true });
        });
    }

    _unregisterClickEvents() {
        this._productDetailTabs.forEach((tab) => {
            tab.removeEventListener('click', this.onClick, { capture: true });
        });
    }

    /**
     * Initialising the template and adding all necessary elements
     *
     * @public
     * @method initTemplate
     */
    initTemplate(state) {
        this._productDetailTabs.forEach((tab) => {
            if (state === 'create') {
                this._setHeadlines(tab);
            } else {
                this._removeHeadlines(tab);
            }
        });
    }

    /**
     * Detects if viewport has changed and executes
     * all necessary methods
     *
     * @private
     */
    _onViewportHasChanged() {
        const opts = this.options;

        if (this._isInAllowedViewports(this._allowedViewports)) {
           this._registerClickEvents();

            // initializes the template by adding headlines
            if (opts.headlines) {
                this.initTemplate('create');
            }
        } else {
            this._unregisterClickEvents();

            // initializes the template by adding headlines
            if (opts.headlines) {
                this.initTemplate('delete');
            }
        }

        this.$emitter.publish('onViewportHasChanged');
    }

    /**
     * click event handler
     *
     * @private
     */
    _onClick(event) {
        // prevent default behaviour of bootstrap offcanvas tabs
        event.preventDefault();
        event.stopImmediatePropagation();
        event.stopPropagation();

        const tab = event.currentTarget;

        if (tab.hasAttribute('href')) {
            const tabTarget = tab.getAttribute('href');
            const target = document.querySelector(tabTarget);

            this._scrollToElement(target);
        }

        this.$emitter.publish('onClick');
    }

    /**
     * Scrolls to the provided element
     *
     * @param  {HTMLElement} target
     * @private
     */
    _scrollToElement(target) {
        ZenScrollUtil.scrollToElement(target, this.options.scrollOffset, this.options.stickyHeaderSelector);
    }

    /**
     * Returns the calculated offset to scroll to
     *
     * @param  {HTMLElement} target
     * @returns {number}
     * @private
     */
    _getOffset(target) {
        return ZenScrollUtil.getScrollPosition(target, this.options.scrollOffset, this.options.stickyHeaderSelector);
    }

    _setHeadlines(tab) {
        const opts = this.options;

        if (this.options.hasDescriptionTitle === true && tab.id.includes('description-tab')) return;

        let content = '';
        let node = tab.firstElementChild;

        if (node !== null) {
            if (node.hasAttribute('class')) {
                node = node.previousSibling;
            }

            content = node.innerHTML ?? node.textContent.trim();
        } else {
            content = tab.childNodes[0].innerHTML ?? tab.childNodes[0].textContent.trim();
        }

        const tabTarget = tab.getAttribute('href');
        const target = document.querySelector(tabTarget);
        const html = `<${opts.elementType} class="product-detail-tab-title product-detail-${tab.id}-title js-content-scroller h2">${content}</${opts.elementType}>`;

        // checks if there is already a headline
        const selector = `.product-detail-${tab.id}-title`;
        const headline = this.el.querySelector(selector)

        if (headline) return;

        target.insertAdjacentHTML('beforebegin', html);

        this.$emitter.publish('onSetHeadlines');
    }

    _removeHeadlines(tab) {
        if (this.options.hasDescriptionTitle === true && tab.id === 'description-tab') return;

        const selector = `.product-detail-${tab.id}-title.js-content-scroller`;
        const headline = this.el.querySelector(selector)

        if (!headline) return;

        headline.remove();

        this.$emitter.publish('onRemoveHeadlines');
    }

    /**
     * Returns if the browser is in the allowed viewports
     * @returns {boolean}
     * @private
     */
    _isInAllowedViewports(allowedViewports) {
        return ( !!allowedViewports.includes(ViewportDetection.getCurrentViewport()))
    }
}
