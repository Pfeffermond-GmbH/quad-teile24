import ViewportDetection from 'src/helper/viewport-detection.helper';

export default class ZenContentAccordionPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * classes needed for bootstrap accordion
         */
        accordionId: 'product-detail-accordion',
        accordionClass: 'accordion',
        collapseClass: 'collapse',
        collapsedClass: 'collapsed',
        accordionItemClass: 'accordion-item',
        accordionCollapseClass: 'accordion-collapse',
        accordionHeaderClass: 'accordion-header',
        accordionButtonClass: 'accordion-button',
        nestedCollapseBtnSelector: '[data-bs-toggle="collapse"]',
        showClass: 'show',
        collapseTargetAttr: 'data-bs-target',

        /**
         * selector for the tabs
         */
        tabSelector: '.product-detail-tab-navigation-link',

        /**
         * selector for the tab content
         */
        tabContentSelector: '.tab-content',

        /**
         * selector for the review tab nav element
         * the selector differs in cms elements so use ^=
         */
        reviewTabNavSelector: '.nav-link[href^="#review-tab"]',

        /**
         * selector for the review accordion nav element
         * the selector differs in cms elements so use ^=
         */
        reviewAccordionNavSelector: '[data-bs-target^="#review-tab"]',

        /**
         * string of allowed viewports
         * array would be merged, but default value should be overwritten
         */
        viewports: '["LG", "XL", "XXL"]',

        /**
         * Sticky Header selector
         * ... needed to check if sticky header is active
         */
        stickyHeaderSelector: '.header-main[data-zen-sticky-header]',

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
        this._productDetailTabsContent = this.el.querySelector(opts.tabContentSelector);
        if (this._productDetailTabs.length === 0 || !this._productDetailTabsContent) return;

        this._templateInitialized = false;
        this._reviewTabNavId = '';

        // convert the string to array
        this._allowedViewports = Array.isArray(opts.viewports) ? opts.viewports : JSON.parse(opts.viewports || "[]");

        this._onViewportHasChanged();
        this._registerEvents();
    }

    /**
     * Detects if viewport has changed and executes
     * all necessary methods
     *
     * @private
     */
    _onViewportHasChanged() {
        if (this._isInAllowedViewports(this._allowedViewports)) {
            this.initTemplate('create');
            this.$emitter.publish('onTemplateCreated');
        } else if (this._templateInitialized === true) {
            this.initTemplate('delete');
            this.$emitter.publish('onTemplateDeleted');
        }

        this.$emitter.publish('onViewportHasChanged');
    }

    /**
     * Register events to handle scroll to behaviour
     * by clicking a defined trigger selector
     * @private
     */
    _registerEvents() {
        document.addEventListener("Viewport/hasChanged", this._onViewportHasChanged.bind(this));

        let tabs = this.el.querySelectorAll('[data-bs-target]');
        tabs.forEach(tab => {
            tab.addEventListener('click', this._scrollToTab.bind(this, tab));
        });
    }

    /**
     * Initialising the template and adding all necessary elements
     *
     * @public
     * @method initTemplate
     */
    initTemplate(state) {
        const opts = this.options;
        if (state === 'create') {
            if (this._templateInitialized === true) return;

            this._productDetailTabsContent.classList.add(opts.accordionClass);
            this._productDetailTabsContent.setAttribute('id', opts.accordionId);

            this._productDetailTabs.forEach((tab, index) => {
                this._createAccordion(tab, index === 0);
            });

            this._moveReviewTabId();

            this._templateInitialized = true;
        } else {
            this._productDetailTabsContent.classList.remove('accordion');
            this._productDetailTabsContent.removeAttribute('id');

            this._productDetailTabs.forEach((tab) => {
                this._removeAccordion(tab);
            });

            this._resetReviewTabId();

            this._templateInitialized = false;
        }
    }

    /**
     * Moves the review tab nav element ID to the accordion
     * button element to make remote-click on .product-detail-reviews-link work
     *
     * @private
     */
    _moveReviewTabId() {
        const opts = this.options;

        const reviewTabNav = this.el.querySelector(opts.reviewTabNavSelector);
        if (reviewTabNav) {
            this._reviewTabNavId = reviewTabNav.getAttribute('id');
            reviewTabNav.removeAttribute('id');
        }

        const reviewAccordionNav = this.el.querySelector(opts.reviewAccordionNavSelector);
        if (reviewAccordionNav) {
            reviewAccordionNav.setAttribute('id', this._reviewTabNavId);
        }
    }

    /**
     * Restores the review tab nav element ID to the default element
     * to make remote-click on .product-detail-reviews-link work,
     * when accordion is destroyed
     *
     * @private
     */
    _resetReviewTabId() {
        const opts = this.options;

        const reviewTab = this.el.querySelector(opts.reviewTabNavSelector);
        if (reviewTab) {
            reviewTab.setAttribute('id', this._reviewTabNavId);
        }
    }

    /**
     * Creates all necessary DOM for bootstrap
     * accordion and calls new instance of accordion
     *
     * @private
     */
    _createAccordion(tab, isFirst) {
        const opts = this.options;
        let content = '';
        let node = tab.firstElementChild;
        const tabTargetSelector = tab.getAttribute('href');

        // get the title
        if (node !== null) {
            if (node.hasAttribute('class')) {
                node = node.previousSibling;
            }

            content = node.innerHTML ?? node.textContent.trim();
        } else {
            content = tab.childNodes[0].innerHTML ?? tab.childNodes[0].textContent.trim();
        }

        // get the target tab content
        const accordionCollapse = document.querySelector(tabTargetSelector);
        if (!accordionCollapse) return;
        accordionCollapse.classList.add(opts.accordionCollapseClass, opts.collapseClass);

        // Omit the data-bs-parent attribute on each .accordion-collapse on mobile devices
        // to make accordion items stay open when another item is opened.
        if (this._isInLargerViewports()) {
            accordionCollapse.setAttribute('data-bs-parent', `#${opts.accordionId}`);
        }

        if (!isFirst) {
            accordionCollapse.classList.remove('show');
        } else {
            accordionCollapse.classList.add('show');
        }

        // Create a button element with class accordion-button
        const accordionButton = document.createElement('button');
        accordionButton.setAttribute('type', 'button');
        accordionButton.setAttribute('data-bs-toggle', 'collapse');
        accordionButton.setAttribute('data-bs-target', tabTargetSelector);
        accordionButton.setAttribute('aria-controls', tabTargetSelector.slice(1));
        accordionButton.innerHTML = content;

        if (!isFirst) {
            accordionButton.classList.add(opts.accordionButtonClass, opts.collapsedClass);
            accordionButton.setAttribute('aria-expanded', 'false');
        } else {
            accordionButton.classList.add(opts.accordionButtonClass);
            accordionButton.setAttribute('aria-expanded', 'true');
        }

        // Create a div element with class accordion-header
        const accordionHeaderContainer = document.createElement(opts.elementType);
        accordionHeaderContainer.classList.add(opts.accordionHeaderClass, `product-detail-${tab.id}-title`);
        accordionHeaderContainer.innerHTML = accordionButton.outerHTML;

        // Create a div element with the class accordion-item
        const accordionItemContainer = document.createElement('div');
        accordionItemContainer.classList.add(opts.accordionItemClass);
        accordionItemContainer.innerHTML = accordionHeaderContainer.outerHTML;

        // insert into DOM
        accordionCollapse.parentNode.insertBefore(accordionItemContainer, accordionCollapse);
        accordionItemContainer.appendChild(accordionCollapse);

        this._handleNestedCollapse(accordionCollapse);

        this.$emitter.publish('onCreateAccordion');
    }

    /**
     * Removes the Bootstrap accordion structure created by _createAccordion function.
     *
     * @private
     */
    _removeAccordion(tab) {
        const opts = this.options;
        const tabTargetSelector = tab.getAttribute('href');

        // get the target tab content
        const accordionCollapse = document.querySelector(tabTargetSelector);

        // Restore the original content (remove Bootstrap classes and attributes)
        accordionCollapse.classList.remove(opts.accordionCollapseClass, opts.collapseClass, opts.collapsedClass, 'show');
        accordionCollapse.removeAttribute('data-bs-parent');
        accordionCollapse.classList.add('show');

        // Get the parent element of the accordion collapse
        const accordionItem = accordionCollapse.closest(`.${opts.accordionItemClass}`);

        if (accordionItem) {
            // Get accordion-header and remove it
            const accordionHeader = accordionItem.querySelector(`.${opts.accordionHeaderClass}`);
            accordionItem.removeChild(accordionHeader);

            // Get the parent of the accordion item
            // and move accordion-collapse out of the accordion item and into the parent
            // then remove the now-empty accordion-item
            const parent = accordionItem.parentElement;
            parent.insertBefore(accordionCollapse, accordionItem);
            parent.removeChild(accordionItem);
        }

        this.$emitter.publish('onRemoveAccordion');
    }

    /**
     * Returns if the browser is in the allowed viewports
     * @returns {boolean}
     * @private
     */
    _isInAllowedViewports(allowedViewports) {
        return ( !!allowedViewports.includes(ViewportDetection.getCurrentViewport()))
    }

    /**
     * Returns if the browser is not in the mobile accordion viewports
     * @returns {boolean}
     * @private
     */
    _isInLargerViewports() {
        return (ViewportDetection.isSM() || ViewportDetection.isMD() || ViewportDetection.isLG() || ViewportDetection.isXL() || ViewportDetection.isXXL());
    }

    /**
     * handles nested collapse elements like the collapse button in the reviews tab.
     * This is necessary because the initial opening of an accordion sets the class
     * of the button of a nested collapse element to `collapsed`.
     * @private
     */
    _handleNestedCollapse(collapseParent) {
        const opts = this.options;
        const nestedCollapseBtn = collapseParent.querySelector(opts.nestedCollapseBtnSelector);
        const nestedCollapseBtnTarget = nestedCollapseBtn ? nestedCollapseBtn.getAttribute(opts.collapseTargetAttr) : null;
        const nestedCollapse = collapseParent.querySelector(nestedCollapseBtnTarget);

        if (nestedCollapse) {
            collapseParent.addEventListener('show.bs.collapse', this._toggleClassOnNested.bind(this, nestedCollapseBtn, nestedCollapse));
        }
    }

    _toggleClassOnNested(nestedCollapseBtn, nestedCollapse) {
        const opts = this.options;
        nestedCollapseBtn.classList.toggle('collapsed', nestedCollapse.classList.contains(opts.showClass));
    }

    _scrollToTab(tab) {
        const opts = this.options;

        setTimeout(() => {
            const currentTab = tab.parentNode || tab;
            const stickyHeader = document.querySelector(opts.stickyHeaderSelector);
            const offset = stickyHeader ? stickyHeader.offsetHeight + 80 : 80;
            const tabPosition = currentTab.getBoundingClientRect().top + window.scrollY;
            const position = tabPosition - offset;

            const isOutofView = tabPosition < window.scrollY + offset;

            if (isOutofView) {
                window.scrollTo({
                    top: position,
                    behavior: 'smooth'
                });
            }
        }, 350);
    }
}
