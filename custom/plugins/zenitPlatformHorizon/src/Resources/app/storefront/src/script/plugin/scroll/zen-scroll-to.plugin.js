export default class ZenScrollToPlugin extends window.PluginBaseClass {
    static options = {
        stickyHeaderSelector: '.header-main[data-zen-sticky-header]',
        additionalOffset: 10,
    };

    init() {
        this._registerEvents();
    }

    _registerEvents() {
        this.el.addEventListener('click', this._scrollTo.bind(this), false);
    }

    _scrollTo(event) {
        event.preventDefault();

        const opts = this.options;

        const targetId = this.el.getAttribute('href').substring(1);
        const targetElement = document.getElementById(targetId);

        const stickyHeader = document.querySelector(opts.stickyHeaderSelector);
        const offset = (stickyHeader ? stickyHeader.offsetHeight : 0) + opts.additionalOffset;

        if (targetElement) {
            const elementPosition = targetElement.getBoundingClientRect().top + window.pageYOffset;
            const offsetPosition = elementPosition - offset;

            window.scrollTo({
                top: offsetPosition,
                behavior: 'smooth'
            });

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
}
