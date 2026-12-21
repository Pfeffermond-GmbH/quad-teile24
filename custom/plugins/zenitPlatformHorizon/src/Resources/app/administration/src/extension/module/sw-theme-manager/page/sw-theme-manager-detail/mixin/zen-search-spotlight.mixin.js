export const zenSearchSpotlightData = () => ({
    zenSearchJumpHandledKey: null,
});

export const zenSearchSpotlightComputed = {
    // identity of the currently requested "Theme-Konfiguration" search jump, null if none is pending
    zenSearchJumpKey() {
        const { zenTab, zenField, zenBlock, zenSection } = this.$route.query;

        if (!zenField && !zenBlock) {
            return null;
        }

        return [zenTab, zenField, zenBlock, zenSection].join('|');
    },
};

// relies on scrollElementIntoView() of the TOC mixin
export const zenSearchSpotlightMethods = {
    scrollToFieldClass(fieldName) {
        if (!fieldName) {
            return;
        }

        const element = document.querySelector('.sw-field-id-' + fieldName);
        this.scrollElementIntoView(element, true);
        this.highlightSearchedField(element);
    },

    // jumps to a card by its title match - `tocId` is the "tabName-blockName" TOC anchor id
    scrollToBlockCard(tocId) {
        if (!tocId) {
            return;
        }

        const anchor = document.getElementById(tocId);
        const card = anchor ? anchor.closest('.mt-card') : null;

        this.scrollElementIntoView(card || anchor, true);
        this.highlightSearchedField(card || anchor);
    },

    // jumps to a section by its title match - `tocId` is the "tabName-blockName-sectionName"
    // anchor id; its next sibling is the section's own field list (not the whole `.mt-card`)
    scrollToSectionAnchor(tocId) {
        if (!tocId) {
            return;
        }

        const anchor = document.getElementById(tocId);
        const target = anchor ? anchor.nextElementSibling : null;

        this.scrollElementIntoView(target || anchor, true);
        this.highlightSearchedField(target || anchor);
    },

    // briefly dims the page with a cutout around the jumped-to element, instead of coloring it
    highlightSearchedField(element) {
        if (!element) {
            return;
        }

        clearTimeout(this.zenSpotlightTimeout);
        this.showZenSpotlight(element);

        this.zenSpotlightTimeout = setTimeout(() => {
            this.removeZenSpotlight();
        }, 1800);
    },

    showZenSpotlight(element) {
        this.removeZenSpotlight(true);

        const overlay = document.createElement('div');
        overlay.className = 'zen-search-spotlight-overlay';
        // appended to body so the fixed overlay isn't clipped by a scroll container's overflow
        document.body.appendChild(overlay);

        this.zenSpotlightOverlay = overlay;
        this.zenSpotlightElement = element;
        element.classList.add('zen-search-spotlight-target');

        this.updateZenSpotlightCutout();

        // starts transparent, fades in on the next frame instead of popping in
        requestAnimationFrame(() => {
            overlay.classList.add('is-visible');
        });

        this.zenSpotlightReposition = () => this.updateZenSpotlightCutout();
        window.addEventListener('scroll', this.zenSpotlightReposition, true);
        window.addEventListener('resize', this.zenSpotlightReposition);
    },

    updateZenSpotlightCutout() {
        if (!this.zenSpotlightOverlay || !this.zenSpotlightElement) {
            return;
        }

        const padding = 8;
        const rect = this.zenSpotlightElement.getBoundingClientRect();
        const top = Math.max(rect.top - padding, 0);
        const left = Math.max(rect.left - padding, 0);
        const right = rect.right + padding;
        const bottom = rect.bottom + padding;

        // punches a hole for the target out of the full-viewport overlay
        this.zenSpotlightOverlay.style.clipPath = `polygon(
            0 0, 100% 0, 100% 100%, 0 100%, 0 ${top}px,
            ${left}px ${top}px, ${left}px ${bottom}px, ${right}px ${bottom}px,
            ${right}px ${top}px, 0 ${top}px
        )`;
    },

    // `immediate` skips the fade-out (used when replacing the spotlight or unmounting)
    removeZenSpotlight(immediate = false) {
        clearTimeout(this.zenSpotlightTimeout);

        if (this.zenSpotlightReposition) {
            window.removeEventListener('scroll', this.zenSpotlightReposition, true);
            window.removeEventListener('resize', this.zenSpotlightReposition);
            this.zenSpotlightReposition = null;
        }

        if (this.zenSpotlightElement) {
            this.zenSpotlightElement.classList.remove('zen-search-spotlight-target');
            this.zenSpotlightElement = null;
        }

        const overlay = this.zenSpotlightOverlay;
        this.zenSpotlightOverlay = null;

        if (!overlay) {
            return;
        }

        if (immediate) {
            overlay.remove();
            return;
        }

        // fade out noticeably quicker than the fade-in, then drop the element once done
        overlay.classList.remove('is-visible');
        overlay.classList.add('is-fading-out');
        setTimeout(() => overlay.remove(), 150);
    },

    // jumps to the theme tab/field that was targeted from the global "Theme-Konfiguration" search result
    handleZenSearchNavigation() {
        if (!this.zenSearchJumpKey || this.zenSearchJumpKey === this.zenSearchJumpHandledKey) {
            return;
        }

        this.zenSearchJumpHandledKey = this.zenSearchJumpKey;

        const { zenTab, zenField, zenBlock, zenSection } = this.$route.query;

        const switchTab = () => {
            if (!zenTab || !this.hasMoreThanOneTab) {
                return;
            }

            // @deprecated tag:v6.8.0 - remove the structuredThemeFields.tabs fallback, added because of backwards
            // compatibility - orderedTabs only exists in newer Shopware 6.7 versions
            const tabNames = Object.keys(this.orderedTabs ?? this.structuredThemeFields.tabs ?? {});
            const targetIndex = tabNames.indexOf(zenTab);

            if (targetIndex === -1) {
                return;
            }

            const tabItems = document.querySelectorAll('.sw-tabs-item');
            tabItems[targetIndex]?.click();
        };

        // give Vue a tick to render the tab navigation before querying `.sw-tabs-item`
        setTimeout(() => {
            this.$nextTick(() => {
                switchTab();

                // wait for the tab content to re-render before the target element exists in the DOM
                setTimeout(() => {
                    if (zenField) {
                        this.scrollToFieldClass(zenField);
                    } else if (zenSection) {
                        this.scrollToSectionAnchor(`${zenTab}-${zenBlock}-${zenSection}`);
                    } else if (zenBlock) {
                        this.scrollToBlockCard(`${zenTab}-${zenBlock}`);
                    }

                    this.$router.replace({ query: {} }).catch(() => {});
                }, 150);
            });
        }, 50);
    },
};
