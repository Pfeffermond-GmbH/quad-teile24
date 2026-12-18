import BaseCustomizeProductEvent from "../../../event/base-customize-product.event";

export default class CustomizeProductEvent extends BaseCustomizeProductEvent {
    tracker = 'Facebook Pixel';

    track() {
        fbq('track', 'CustomizeProduct');
    }
}