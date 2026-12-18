import BasePageViewEvent from "../../../../event/base-page-view.event";

export default class PageViewEvent extends BasePageViewEvent {
    tracker = 'Google Ads Remarketing';

    track(products){
        gtag('event', 'page_view', {
            'send_to': 'ads',
            'value': 0,
            'page_title': document.title,
            'items': products.googleAds().products
        });
    }
}