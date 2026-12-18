import BaseViewSearchEvent from "../../../event/base-view-search.event";

export default class ViewSearchEvent extends BaseViewSearchEvent {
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