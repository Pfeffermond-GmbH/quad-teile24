import ViewportDetection from 'src/helper/viewport-detection.helper';
import AOS from '../../vendor/aos';

export default class ZenScrollListingAnimationPlugin extends window.PluginBaseClass {

    static options = {
        animationClass: '.zen-animate-listing',
        animationType: 'listing-fade-in-bottom',
        animationDuration: 1000,
        animationDelay: 250,
        offset: 0,
        scrollContainer: null,
        cols: {}
    };

    init() {
        const opts = this.options;

        this._elements = this.el.querySelectorAll(opts.animationClass);

        if (!this._elements) {
            if (this.el.classList.contains(opts.animationClass.slice(1))) {
                this._elements = [this.el];
            } else {
                return;
            }
        }

        this._addAttributes();
        this._registerEvents();
    }

    _registerEvents() {
        // AOS only measures the positions on init, so layout changes until the page is loaded need a refresh
        if (document.readyState !== 'complete') {
            window.addEventListener('load', this._refreshAOS.bind(this), { once: true });
        }

        const listingEl = document.querySelector('.cms-element-product-listing-wrapper');
        if (!listingEl) return;

        document.addEventListener("Viewport/hasChanged", this._addAttributes.bind(this));

        const listingPlugin = window.PluginManager.getPluginInstanceFromElement(listingEl, 'Listing');

        // Check for ZenListingColumns configuration
        const listingColumnsEl = document.querySelector('[data-zen-listing-columns]');
        const listingColumnsPlugin = listingColumnsEl
            ? window.PluginManager.getPluginInstanceFromElement(listingColumnsEl, 'ZenListingColumns')
            : null;

        if (listingColumnsPlugin) {
            // If custom column classes are defined, subscribe to the changeClasses event
            listingColumnsPlugin.$emitter.subscribe('changeClasses.ZenScrollListingAnimationPlugin', () => {
                this._prepareElements();
            });
        } else {
            listingPlugin.$emitter.subscribe('Listing/afterRenderResponse.ZenScrollListingAnimationPlugin', () => {
                this._prepareElements();
            });
        }
    }

    _prepareElements() {
        const opts = this.options;

        this._elements = document.querySelectorAll(opts.animationClass);
        if (!this._elements || !this._elements.length) return;

        this._addAttributes();
    }

    _addAttributes() {
        const opts = this.options;
        let animationDelay = parseFloat(opts.animationDelay);
        let delay = animationDelay;
        let viewport = ViewportDetection.getCurrentViewport();
        let elementIndex = 1;
        let directlyVisibleElementCount = this._countVisibleElements(this._elements);

        this._elements.forEach((element) => {
            delay = elementIndex * animationDelay;

            elementIndex++;

            // reset element indexer
            // take directly visible element into account
            if (directlyVisibleElementCount) {
                if (elementIndex > directlyVisibleElementCount) {
                    elementIndex = 1;
                    directlyVisibleElementCount = null;
                }
            } else {
                if (elementIndex > opts.cols[viewport]) {
                    elementIndex = 1;
                }
            }

            // Set CSS custom properties for duration & delay
            element.style.setProperty('--aos-duration', `${this.options.animationDuration}ms`);
            element.style.setProperty('--aos-delay', `${delay}ms`);
            element.setAttribute('data-aos', `zen-${this.options.animationType}`);
        });

        this._initAOS();
    }

    _countVisibleElements(elements) {
        let visibleCount = 0;

        elements.forEach((element) => {
            if (this._isVisible(element)) {
                visibleCount++;
            }
        });

        return visibleCount;
    }

    _isVisible(element) {
        const offset = this.options.offset;
        const viewTop = (
            this.options.scrollContainer && this.options.scrollContainer.scrollTop
        ) || window.pageYOffset;
        const viewBottom =
            viewTop + Math.min(window.document.documentElement.clientHeight, this._getInnerHeight()) - offset;
        const top = this._offsetTop(element);
        const bottom = top + element.clientHeight;

        return top <= viewBottom && bottom >= viewTop;
    }

    _getInnerHeight() {
        if ('innerHeight' in window) {
            return window.innerHeight;
        }

        return document.documentElement.clientHeight;
    }

    _offsetTop(element) {
        // SVG elements don't have an offsetTop in Firefox.
        // This will use their nearest parent that has an offsetTop.
        // Also, using ('offsetTop' of element) causes an exception in Firefox.
        while (element && element.offsetTop === undefined) {
            element = element.parentNode;
        }

        if (!element) {
            return 0;
        }
        let top = element.offsetTop;
        while (element.offsetParent) {
            element = element.offsetParent;
            top += element.offsetTop;
        }
        return top;
    }

    _initAOS() {
        AOS.init({
            offset: this.options.offset,
            once: true
        });
    }

    _refreshAOS() {
        AOS.refresh();
    }
}