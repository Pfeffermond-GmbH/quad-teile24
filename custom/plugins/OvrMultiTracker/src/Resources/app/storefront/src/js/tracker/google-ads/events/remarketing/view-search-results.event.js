import BaseViewSearchEvent from "../../../../event/base-view-search.event";

export default class ViewSearchResultsEvent extends BaseViewSearchEvent {
    tracker = 'Google Ads Remarketing';

    track(summary) {
        gtag('event', 'view_search_results', {
            'send_to': 'ads',
            'items': summary.products.googleAds().products,
        });
    }
}