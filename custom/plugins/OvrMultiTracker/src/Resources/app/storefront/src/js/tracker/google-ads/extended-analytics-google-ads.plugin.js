import BaseExtendedAnalyticsPlugin from "../base-extended-analytics.plugin";
import AddToCartEvent from "./events/remarketing/add-to-cart.event";
import PurchaseEvent from "./events/remarketing/purchase.event";
import ViewItemEvent from "./events/remarketing/view-item.event";
import ViewItemListEvent from "./events/remarketing/view-item-list.event";
import ViewSearchResultsEvent from "./events/remarketing/view-search-results.event";
import PageViewEvent from "./events/remarketing/page-view.event";
import ConversionEvent from "./events/conversion.event";

export default class ExtendedAnalyticsGoogleAdsPlugin extends BaseExtendedAnalyticsPlugin {

    init() {
        if (window.ovrMultiTrackerGoogleConsentModeAlwaysLoad) {
            super.init({gtag: true, googleConsentMode: true}).then(() => {
                this.setGoogleConsentMode();
            });
            this.registerDefaultEvents();
            this.handleEvents();
        } else {
            super.init({gtag: true}).then(() => {
                this.setGoogleConsentMode();
                this.registerDefaultEvents();
                this.handleEvents();
            });
        }
    }

    registerDefaultEvents() {
        this.registerEvent(AddToCartEvent);
        this.registerEvent(PurchaseEvent);
        this.registerEvent(ViewItemEvent);
        this.registerEvent(ViewItemListEvent);
        this.registerEvent(ViewSearchResultsEvent);
        this.registerEvent(PageViewEvent);
        this.registerEvent(ConversionEvent);
    }

    setGoogleConsentMode() {
        gtag('consent', 'update', {
            'ad_storage': 'granted',
            'ad_user_data': 'granted',
            'ad_personalization': 'granted',
        });
    }
}