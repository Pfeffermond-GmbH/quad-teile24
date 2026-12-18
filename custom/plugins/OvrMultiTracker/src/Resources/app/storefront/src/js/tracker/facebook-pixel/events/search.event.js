import BaseViewSearchEvent from "../../../event/base-view-search.event";

export default class SearchEvent extends BaseViewSearchEvent {
    tracker = 'Facebook Pixel';

    track(summary) {
        fbq('track', 'Search', {
            'content_category': summary.category,
            'content_ids': summary.products.facebookPixel().contentIds,
            'contents': summary.products.facebookPixel().contents,
            'currency': summary.currency,
            'search_string': summary.searchString,
            'value': 0
        });
    }
}