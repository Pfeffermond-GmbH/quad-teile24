import ThemeUtil from './script/utility/zen-theme.util';
import BtnLoadingUtil from './script/utility/zen-btn-loading.util';

function registerPlugins(manager) {
    manager.register('ZenHeaderTooltips', () => import('./script/plugin/header/zen-header-tooltips.plugin'), '[data-zen-header-tooltips]');
    manager.register('ZenHeaderHover', () => import('./script/plugin/header/zen-header-hover.plugin'), '.header-bg-opacity [data-zen-header-hover]');
    manager.register('ZenQuantityInputPackunit', () => import('./script/plugin/buy-widget/zen-quantity-input-packunit.plugin'), '[data-zen-quantity-input-packunit]');
    // @deprecated tag:v6.8.0 - remove together with the zen-cart-offcanvas-prevent theme setting
    manager.register('ZenAddToCartPreventOffcanvas', () => import('./script/plugin/buy-widget/zen-add-to-cart-prevent-offcanvas.plugin'), 'body:not(.is-ctl-checkout) [data-zen-add-to-cart-prevent-offcanvas]');
    // delegates to native AddToCart; body:not(.is-ctl-checkout) prevents offcanvas from opening in checkout
    manager.register('ZenQuickviewAddToCart', () => import('./script/plugin/buy-widget/zen-quickview-add-to-cart.plugin'), 'body:not(.is-ctl-checkout) [data-zen-quickview-add-to-cart]');
    manager.register('ZenBlockPrices', () => import('./script/plugin/buy-widget/zen-block-prices.plugin'), '[data-zen-block-prices]');
    manager.register('ZenOffCanvasTopBar', () => import ('./script/plugin/offcanvas/zen-offcanvas-top-bar.plugin'), '[data-zen-off-canvas-top-bar]');
    manager.register('ZenOffCanvasAddByNumber', () => import ('./script/plugin/offcanvas/zen-offcanvas-add-by-number.plugin'), '[data-zen-add-by-number-offcanvas]');
    manager.register('ZenOffCanvasCookieConfigurationReinit', () => import ('./script/plugin/offcanvas/zen-offcanvas-cookie-configuration-reinit.plugin'), '[data-off-canvas-menu]');
    manager.register('ZenOffcanvasSwipeToClose', () => import ('./script/plugin/offcanvas/zen-offcanvas-swipe-to-close.plugin'), 'body');
    manager.register('ZenTextSlider', () => import ('./script/plugin/slider/zen-text-slider.plugin'), '.offcanvas [data-zen-text-slider="true"], .top-bar [data-zen-text-slider="true"]');
    manager.register('ZenPreloader', () => import ('./script/plugin/animation/zen-preloader.plugin'), '[data-zen-preloader="true"]');
    manager.register('ZenStickyHeader', () => import ('./script/plugin/sticky/zen-sticky-header.plugin'), '[data-zen-sticky-header="true"]');
    manager.register('ZenSearchOverlay', () => import ('./script/plugin/search/zen-search-overlay.plugin'), '[data-zen-toggle="overlay"]');
    manager.register('ZenSearchExpandable', () => import ('./script/plugin/search/zen-search-expandable.plugin'), '.search-toggle-btn[data-bs-toggle="collapse"]');
    manager.register('ZenSearchCategoryFilter', () => import ('./script/plugin/search/zen-search-category-filter.plugin'), '[data-zen-search-category-filter]');
    manager.register('ZenOpenFilter', () => import ('./script/plugin/listing/zen-open-filter.plugin'), '[data-zen-open-filter="true"]');
    manager.register('ZenExpandableCategoryNavigation', () => import ("./script/plugin/sidebar/zen-expandable-category-navigation.plugin"), '.category-navigation-toggle[data-bs-toggle="collapse"]')
    manager.register('ZenFilterBoundary', () => import ('./script/plugin/listing/zen-filter-boundary.plugin'), '.filter-panel-wrapper');
    manager.register('ZenFilterMore', () => import ('./script/plugin/listing/zen-filter-more.plugin'), '.filter-panel-wrapper');
    manager.register('ZenAnimation', () => import ('./script/plugin/animation/zen-animation.plugin'), '[data-zen-animation]');
    manager.register('ZenCoverSwitch', () => import ('./script/plugin/listing/zen-cover-switch.plugin'), '[data-zen-cover-switch]');
    manager.register('ZenVariantSwitch', () => import ('./script/plugin/listing/zen-variant-switch.plugin'), '[data-zen-variant-switch]');
    manager.register('ZenListingColumns', () => import ('./script/plugin/listing/zen-listing-columns.plugin'), '[data-zen-listing-columns]');
    manager.register('ZenProductBoxListActions', () => import ('./script/plugin/listing/zen-product-box-list-actions.plugin'), '.product-box.box-list');
    manager.register('ZenTooltip', () => import ('./script/plugin/tooltip/zen-tooltip.plugin'), '[data-zen-tooltip]');
    manager.register('ZenScrollCmsAnimation', () => import('./script/plugin/animation/zen-scroll-cms-animation.plugin'), CSS.supports('selector(:has(*)') ? '[data-zen-scroll-cms-animation]:has(.zen-animate)' : '[data-zen-scroll-cms-animation]');
    manager.register('ZenScrollListingAnimation', () => import ('./script/plugin/animation/zen-scroll-listing-animation.plugin'), '[data-zen-scroll-listing-animation]');
    manager.register('ZenScrollTo', () => import('./script/plugin/scroll/zen-scroll-to.plugin'), '.page-wrapper a[href^="#"]:not([href="#"]):not([data-bs-toggle])');
    manager.register('ZenScrollUp', () => import ('./script/plugin/scroll/zen-scroll-up.plugin'), '[data-scroll-up]');
    manager.register('ZenScrollbarWidth', () => import ("./script/plugin/layout/zen-scrollbar-width.plugin"), 'body');
    manager.register('ZenCollapseTopBar', () => import ('./script/plugin/header/zen-collapse-top-bar.plugin'), '.top-bar-toggle-btn[data-bs-toggle="collapse"]');
    manager.register('ZenGalleryScroller', () => import ('./script/plugin/gallery/zen-gallery-scroller.plugin'), '[data-zen-gallery-scroller]');
    manager.register('ZenGalleryGrid', () => import ('./script/plugin/gallery/zen-gallery-grid.plugin'), '[data-zen-gallery-grid="true"]');
    manager.register('ZenNewsletterAdditionals', () => import ('./script/plugin/footer/zen-newsletter-additionals.plugin'), '[data-zen-newsletter-additional]');
    manager.register('ZenParallaxMousemove', () => import ('./script/plugin/animation/zen-parallax-mousemove.plugin'), '[data-zen-parallax-mousemove]');
    manager.register('ZenContentLinear', () => import ('./script/plugin/tabs/zen-content-linear.plugin'), '[data-zen-content-linear]');
    manager.register('ZenContentScroller', () => import ('./script/plugin/tabs/zen-content-scroller.plugin'), '[data-zen-content-scroller]');
    manager.register('ZenContentAccordion', () => import ('./script/plugin/tabs/zen-content-accordion.plugin'), '[data-zen-content-accordion]');
    manager.register('ZenLazyTabVideo', () => import ('./script/plugin/tabs/zen-lazy-tab-video.plugin'), '[data-zen-lazy-tab-iframe-src], [data-zen-lazy-tab-gdpr-video]');
    manager.register('ZenQuickviewModal', () => import ('./script/plugin/quickview/zen-quickview-modal.plugin'), '.quickview-toggle, .btn-quickview');
    manager.register('ZenQuickviewClose', () => import ('./script/plugin/quickview/zen-quickview-close.plugin'), '[data-zen-quickview]');
    manager.register('ZenQuickviewVariantSwitch', () => import ('./script/plugin/quickview/zen-quickview-variant-switch.plugin'), '[data-zen-quickview-variant-switch]');
    manager.register('ZenCookiePermission', () => import ('./script/plugin/cookie/zen-cookie-permission.plugin'), '[data-cookie-permission]');
    manager.register('ZenSticky', () => import ('./script/plugin/sticky/zen-sticky.plugin'), '[data-zen-sticky="true"]');
    manager.register('ZenSticky', () => import ('./script/plugin/sticky/zen-sticky.plugin'), '[data-zen-gallery-scroller="true"] .gallery-slider-thumbnails-container', {checkHeight: false});
    manager.register('ZenNavScroller', () => import ('./script/plugin/navbar/zen-nav-scroller.plugin'), '[data-zen-nav-scroller]');
    manager.register('ZenNavbar', () => import ('./script/plugin/navbar/zen-navbar.plugin'), '[data-navbar]');
    manager.register('ZenFlyoutFullscreen', () => import ('./script/plugin/navbar/zen-flyout-fullscreen.plugin'), '.is-flyout-fullscreen [data-navbar]');
    manager.register('ZenSearchBanner', () => import ("./script/plugin/search/zen-search-banner.plugin"), '[data-zen-search-banner]');
    manager.register('ZenGalleryImageBorderRadius', () => import('./script/plugin/gallery/zen-gallery-image-border-radius.plugin'), '[data-zen-gallery-image-border-radius]');
    manager.register('ZenCategorySlider', () => import('./script/plugin/slider/zen-category-slider.plugin'), '[data-zen-category-slider]');
    manager.register('ZenMarquee', () => import('./script/plugin/slider/zen-marquee.plugin'), '[data-zen-marquee]');
    manager.register('ZenBrandSlider', () => import('./script/plugin/slider/zen-brand-slider.plugin'), '[data-zen-brand-slider]');
    manager.register('ZenTestimonialSlider', () => import('./script/plugin/slider/zen-testimonial-slider.plugin'), '[data-zen-testimonial-slider]');
    manager.register('ZenAccordion', () => import('./script/plugin/tabs/zen-accordion.plugin'), '[data-zen-accordion]');
    manager.register('ZenHotspot', () => import('./script/plugin/hotspot/zen-hotspot.plugin'), '[data-zen-hotspot]');
    manager.register('ZenShopTheLook', () => import('./script/plugin/hotspot/zen-shop-the-look.plugin'), '[data-zen-shop-the-look]');
    manager.register('ZenBeforeAfter', () => import('./script/plugin/comparison/zen-before-after.plugin'), '[data-zen-before-after]');
    manager.register('ZenPasswordToggle', () => import('./script/plugin/forms/zen-password-toggle.plugin'), '.has-pw-toggle .form-group input[type="password"]');
    manager.register('ZenPromotionAutoSubmit', () => import('./script/plugin/forms/zen-promotion-auto-submit.plugin'), '#addPromotionInput, #addPromotionOffcanvasCartInput');
    manager.register('ZenQuantitySelectSelector', () => import('./script/plugin/quantity/zen-quantity-select-selector.plugin'), '[data-zen-quantity-select-selector]');
    manager.register('ZenHeaderWishlistWidget', () => import('./script/plugin/header/zen-wishlist-widget.plugin'), '[data-zen-wishlist-widget]');
    manager.register('ZenAccountInfo', () => import('./script/plugin/header/zen-account-info.plugin'), '[data-zen-account-info]');

    /*
    register reinitializations
    */
    manager.register('ZenUtilReInitListingRenderResponse', () => import ('./script/plugin/reinit/zen-util-reinit.plugin'), '[data-listing]', {eventName: 'Listing/afterRenderResponse'});
    manager.register('ZenUtilReInitAfterInitSlider', () => import ('./script/plugin/reinit/zen-util-reinit.plugin'), '[data-product-slider]', {eventName: 'afterInitSlider'});
    manager.register('ZenUtilReInitModalOpen', () => import ('./script/plugin/reinit/zen-util-reinit.plugin'), '[data-ajax-modal][data-url]', {eventName: 'ajaxModalOpen'});
    manager.register('ZenUtilReInitVariantSwitch', () => import ('./script/plugin/reinit/zen-util-reinit.plugin'), '[data-zen-quickview-variant-switch]', {eventName: 'onChange'});
    manager.register('ZenUtilReInitWishlistProductAdded', () => import ('./script/plugin/reinit/zen-util-reinit.plugin'), '[data-wishlist-storage]', {eventName: 'Wishlist/onProductAdded'});
    manager.register('ZenUtilReInitWishlistProductRemoved', () => import ('./script/plugin/reinit/zen-util-reinit.plugin'), '[data-wishlist-storage]', {eventName: 'Wishlist/onProductRemoved'});
}

registerPlugins(window.PluginManager);

/*
run utils
*/
ThemeUtil.initUtils();
BtnLoadingUtil.init();

/*
hot reload
*/
if (module.hot) {
    module.hot.accept();
}
