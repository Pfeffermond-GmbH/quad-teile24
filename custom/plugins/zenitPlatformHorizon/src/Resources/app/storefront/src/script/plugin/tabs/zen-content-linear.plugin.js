import ViewportDetection from 'src/helper/viewport-detection.helper';

export default class ZenContentLinearPlugin extends window.PluginBaseClass {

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
         * should there be headlines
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

        this._productDetailTabs = this.el.querySelectorAll(opts.tabSelector);

        if (this._productDetailTabs.length === 0) return;

        // convert the string to array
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
            // Initialises the template by adding headlines
            if (opts.headlines) {
                this.initTemplate('create');
            }
        } else {
            // Initialises the template by adding headlines
            if (opts.headlines) {
                this.initTemplate('delete');
            }
        }

        this.$emitter.publish('onViewportHasChanged');
    }

    _setHeadlines(tab) {
        const opts = this.options;

        if (tab.getAttribute('aria-controls').includes('review-tab-') && !tab.id) {
            tab.id = this._reviewTabNavId;
        }

        if (this.options.hasDescriptionTitle === true && tab.id === 'description-tab') return;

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

        // checks if there is already a headline
        const selector = `.product-detail-${tab.id}-title`;
        let headline = this.el.querySelector(selector)

        if (headline) return;

        const tabTarget = tab.getAttribute('href');
        const target = document.querySelector(tabTarget);
        const html = `<${opts.elementType} class="product-detail-tab-title product-detail-${tab.id}-title js-content-linear h2">${content}</${opts.elementType}>`;

        target.insertAdjacentHTML('beforebegin', html);
        this.$emitter.publish('onSetHeadlines');

        // get headline again because it didn't exist yet
        headline = this.el.querySelector(selector)

        //id should be removed from hidden tab-navigation and set to review section to ensure that the page can scroll to it
        if (tab.id.includes('review-tab-')) {
            this._reviewTabNavId = tab.id;
            tab.removeAttribute('id');
            headline.setAttribute('id', this._reviewTabNavId);
            headline.setAttribute('aria-controls', this._reviewTabNavId + '-pane');
        }
    }

    _removeHeadlines(tab) {
        // id needs to be set due to previous removal
        if (tab.getAttribute('aria-controls')?.includes('review-tab-') && !tab.id) {
            tab.setAttribute('id', this._reviewTabNavId);
        }

        if (this.options.hasDescriptionTitle === true && tab.id === 'description-tab') return;

        const selector = `.product-detail-${tab.id}-title.js-content-linear`;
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
