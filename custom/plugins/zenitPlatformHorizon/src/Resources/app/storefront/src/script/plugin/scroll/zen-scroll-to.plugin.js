import ZenScrollUtil from '../../utility/zen-scroll.util';

export default class ZenScrollToPlugin extends window.PluginBaseClass {
    static options = {
        stickyHeaderSelector: '.header-main[data-zen-sticky-header]',
        additionalOffset: 10,
        remoteClickScrollDelay: 400,
    };

    init() {
        this._registerEvents();
    }

    _registerEvents() {
        this.el.addEventListener('click', this._scrollTo.bind(this), false);
    }

    _scrollTo(event) {
        event.preventDefault();

        if (this.el.hasAttribute('data-remote-click')) {
            this._scrollAfterRemoteClick();
            return;
        }

        const href = this.el.getAttribute('href');
        if (!href) return;

        const targetElement = document.getElementById(href.substring(1));
        if (!targetElement) return;

        window.history.pushState(null, '', href);

        this._scrollToTarget(targetElement);
    }

    /**
     * RemoteClickPlugin activates the target tab/accordion, which shifts the layout,
     * so the scroll happens here after the switch instead of in RemoteClickPlugin
     * (delegated via scrollToElement: false in its options)
     *
     * @private
     */
    _scrollAfterRemoteClick() {
        let remoteOptions = null;
        try {
            remoteOptions = JSON.parse(this.el.getAttribute('data-remote-click-options'));
        } catch (e) {
            return;
        }

        if (!remoteOptions || remoteOptions.scrollToElement !== false) return;

        const targetElement = document.querySelector(remoteOptions.selector);
        if (!targetElement) return;

        window.setTimeout(() => this._scrollToTarget(targetElement), this.options.remoteClickScrollDelay);
    }

    /**
     * @param {HTMLElement} targetElement
     * @private
     */
    _scrollToTarget(targetElement) {
        ZenScrollUtil.scrollToElement(targetElement, this.options.additionalOffset, this.options.stickyHeaderSelector);

        /*
        This logic ensures that skip-links (e.g. "Skip to content") work correctly
        in combination with custom JavaScript scrolling and sticky headers.
        Since the anchor target is usually a non-focusable element (like a <div>),
        we temporarily make it focusable, set the focus, and then clean it up afterwards.
        This allows screen readers and keyboard users to continue tabbing from the correct position.
        */
        const originalTabIndex = targetElement.getAttribute('tabindex');
        targetElement.setAttribute('tabindex', '-1');
        targetElement.focus({ preventScroll: true });

        // Restore the original tabindex after a short delay for better accessibility support
        window.setTimeout(() => {
            if (originalTabIndex === null) {
                targetElement.removeAttribute('tabindex');
            } else {
                targetElement.setAttribute('tabindex', originalTabIndex);
            }
        }, 50);
    }
}
