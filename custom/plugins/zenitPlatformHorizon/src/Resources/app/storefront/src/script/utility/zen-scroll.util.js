const STICKY_HEADER_SELECTOR = '.header-main[data-zen-sticky-header]';

export default class ZenScrollUtil {

    /**
     * Scrolls to an element and keeps the height of the sticky header and the offset free above it
     *
     * @param {HTMLElement} element
     * @param {number} offset
     * @param {string} stickyHeaderSelector
     */
    static scrollToElement(element, offset = 0, stickyHeaderSelector = STICKY_HEADER_SELECTOR) {
        window.scrollTo({
            top: ZenScrollUtil.getScrollPosition(element, offset, stickyHeaderSelector),
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
        });
    }

    /**
     * Returns the scroll position of an element below the sticky header
     *
     * @param {HTMLElement} element
     * @param {number} offset
     * @param {string} stickyHeaderSelector
     * @returns {number}
     */
    static getScrollPosition(element, offset = 0, stickyHeaderSelector = STICKY_HEADER_SELECTOR) {
        const stickyHeader = document.querySelector(stickyHeaderSelector);
        const stickyHeaderHeight = stickyHeader ? stickyHeader.getBoundingClientRect().height : 0;

        return element.getBoundingClientRect().top + window.scrollY - stickyHeaderHeight - offset;
    }
}
