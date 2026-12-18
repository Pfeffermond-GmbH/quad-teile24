import BaseSearchAjaxEvent from "../../../event/base-search-ajax.event";

export default class SearchAjaxEvent extends BaseSearchAjaxEvent {
    tracker = 'Google Analytics Four';

    track(summary) {
        gtag('event', 'search', {
            'send_to': 'gafour',
            'search_term': summary.searchString,
        });
    }
}