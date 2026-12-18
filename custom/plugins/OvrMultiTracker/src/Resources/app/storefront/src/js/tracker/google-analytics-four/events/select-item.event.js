import BaseSelectItemEvent from "../../../event/base-select-item.event";

export default class SelectItemEvent extends BaseSelectItemEvent {
    tracker = 'Google Analytics Four';

    track(helper) {
        gtag('event', 'select_item', {
            'send_to': 'gafour',
            'items': [helper.googleAnalyticsFour()],
            'item_list_name': helper.list
        });
    }
}
