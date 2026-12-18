/**
 * @private
 * @param {ShopwareAnalytics} analytics
 */
export default function handleSearchPerformedEvent(analytics) {
    const forward = (eventName) => (event) => {
        analytics.track(eventName, event.detail);
    };

    document.addEventListener('product:search-performed', forward('product:search-performed'));
    document.addEventListener('product:search-suggestion-product-viewed', forward('product:search-suggestion-product-viewed'));
}
