import BaseViewSearchEvent from "../../../event/base-view-search.event";

export default class ViewSearchEvent extends BaseViewSearchEvent {
    tracker = 'Google Analytics Four';

    track(summary) {
        gtag('event', 'search', {
            'send_to': 'gafour',
            'search_term': summary.searchString,
        });
    }
}