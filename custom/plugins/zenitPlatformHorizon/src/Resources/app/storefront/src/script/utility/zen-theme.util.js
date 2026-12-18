const PRODUCT_BOX_TOOLTIP_SELECTOR = `.product-box [data-zen-toggle="tooltip"]`;
const PRODUCT_WISHLIST_TOOLTIP_SELECTOR = `.product-box .product-wishlist-btn[data-zen-toggle="tooltip"]`;
const CONFIGURATOR_TOOLTIP_SELECTOR = `.has-tooltips .product-detail-configurator-option-label.is-display-media, .has-tooltips .product-detail-configurator-option-label.is-display-color`;

export default class ZenThemeUtil {

    /**
     * Initialize Tooltip plugin everywhere
     * @see https://getbootstrap.com/docs/4.3/components/tooltips/#example-enable-tooltips-everywhere
     */
    static initProductBoxTooltips() {
        return new bootstrap.Tooltip(document.body, {
            selector: PRODUCT_BOX_TOOLTIP_SELECTOR,
            delay: {
                show: 500,
                hide: 100
            }
        });
    }

    static initConfiguratorTooltips() {
        return new bootstrap.Tooltip(document.body, {
            selector: CONFIGURATOR_TOOLTIP_SELECTOR
        });
    }

    static updateWishlistTooltip() {
        const tooltipElements = document.querySelectorAll(PRODUCT_WISHLIST_TOOLTIP_SELECTOR);

        tooltipElements.forEach(el => {
            let tooltipInstance = bootstrap.Tooltip.getInstance(el);
            const options = el.getAttribute('data-add-to-wishlist-options');
            if (!options) return;

            try {
                const parsedOptions = JSON.parse(options);
                const isAdded = el.classList.contains('product-wishlist-added');
                const newTitle = isAdded ? parsedOptions.texts.remove : parsedOptions.texts.add;

                if (tooltipInstance) {
                    tooltipInstance.setContent({ '.tooltip-inner': newTitle });
                    el.setAttribute('data-bs-original-title', newTitle);
                    el.setAttribute('aria-label', newTitle);
                }
            } catch {
             //
            }
        });
    }

    static initUtils() {
        this.initProductBoxTooltips();
        this.initConfiguratorTooltips();
    }
}
