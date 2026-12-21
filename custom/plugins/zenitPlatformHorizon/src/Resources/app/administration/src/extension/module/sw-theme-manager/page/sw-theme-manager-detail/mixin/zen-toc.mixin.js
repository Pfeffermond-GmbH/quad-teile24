// viewport offset a TOC jump scrolls its target to - also the line that marks the current TOC section
const zenTocScrollOffset = 350;

export const zenTocData = () => ({
    activeTocBlock: null,
    activeTocSection: null,
    zenTocScrollContainer: null,
    zenTocScrollFrame: null,
    excludeFromToc: [
        'default-eCommerce' // shopware default block is rendered empty
    ],
});

export const zenTocMethods = {
    waitForDOMToUpdate() {
        // use setTimeout with a small timeout, so the DOM has some time
        setTimeout(() => {
            this.$nextTick(() => {
                this.observeTabs();
            });
        }, 50);
    },

    observeTabs() {
        const container = document.querySelector('.sw-page .sw-page__main-content-inner');

        this.zenTocScrollContainer?.removeEventListener('scroll', this.onZenTocScroll);
        this.zenTocScrollContainer = container;
        this.zenTocScrollContainer?.addEventListener('scroll', this.onZenTocScroll, { passive: true });

        this.updateActiveTocSection();
    },

    onZenTocScroll() {
        if (this.zenTocScrollFrame) {
            return;
        }

        this.zenTocScrollFrame = window.requestAnimationFrame(() => {
            this.zenTocScrollFrame = null;
            this.updateActiveTocSection();
        });
    },

    // the current section is the last one whose top has passed zenTocScrollOffset (the first one
    // before any has), or the last one at all once the container is scrolled to the end, as it
    // may never reach that line - the current block is the one containing that section
    updateActiveTocSection() {
        const container = this.zenTocScrollContainer;
        const anchors = Array.from(document.querySelectorAll('.zen-theme-config-toc__anchor_block_section'));

        if (!container || anchors.length === 0) {
            this.activeTocSection = null;
            this.activeTocBlock = null;

            return;
        }

        const isScrolledToEnd = container.scrollTop + container.clientHeight >= container.scrollHeight - 1;
        let activeAnchor = anchors[0];

        anchors.forEach(anchor => {
            const section = anchor.closest('.sw-card-section') || anchor;

            if (isScrolledToEnd || section.getBoundingClientRect().top <= zenTocScrollOffset + 1) {
                activeAnchor = anchor;
            }
        });

        this.activeTocSection = activeAnchor.id;
        this.activeTocBlock = activeAnchor.closest('.mt-card')?.querySelector('.zen-theme-config-toc__anchor')?.id ?? null;
    },

    onScrollTo(value = null) {
        if (!value || value.length === 0) {
            return;
        }

        this.scrollElementIntoView(document.getElementById(value));
    },

    scrollElementIntoView(element, instant = false) {
        const container = document.querySelector('.sw-page .sw-page__main-content-inner');  // container element
        if (element && container) {
            const elementTop = element.getBoundingClientRect().top + container.scrollTop;
            const scrollToPosition = elementTop - zenTocScrollOffset;

            // scroll to target - take offset into account
            container.scrollTo({
                top: scrollToPosition,
                behavior: instant ? 'auto' : 'smooth',
            });
        }
    },

    zenTocDetach() {
        this.zenTocScrollContainer?.removeEventListener('scroll', this.onZenTocScroll);
    },
};
