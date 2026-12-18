import BaseViewProductEvent from "../../../event/base-view-product.event";

export default class ViewContentEvent extends BaseViewProductEvent {
    tracker = 'Facebook Pixel';

    track(product) {
        fbq('track', 'ViewContent', product.facebookPixel());
    }
}
