import BaseSelectItemEvent from "../../../event/base-select-item.event";

export default class SelectItemEvent extends BaseSelectItemEvent {
    tracker = 'Google Tag Manager';

    track(helper) {
        dataLayer.push({ecommerce: null});
        dataLayer.push({
            'event': 'select_item',
            'ecommerce': {
                'items': [helper.googleAnalyticsFour()],
            }
        });
    }
}
