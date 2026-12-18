import BaseSearchAjaxEvent from "../../../event/base-search-ajax.event";

export default class SearchAjaxEvent extends BaseSearchAjaxEvent {
    tracker = 'Google Tag Manager';

    track(summary) {
        dataLayer.push({ecommerce: null});
        dataLayer.push({
            'event': 'search',
            'ecommerce': {
                'search_term': summary.searchString,
            }
        });
    }
}