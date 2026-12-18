import BaseExtendedAnalyticsPlugin from "../base-extended-analytics.plugin";
import AddToCartEvent from "./events/remarketing/add-to-cart.event";
import ConversionEvent from "./events/conversion.event";
import ViewCategoryEvent from "./events/remarketing/view-category.event";
import ViewHomeEvent from "./events/remarketing/view-home.event";
import ViewProductEvent from "./events/remarketing/view-product.event";
import ViewSearchResultsEvent from "./events/remarketing/view-search-results.event";
import PurchaseEvent from "./events/remarketing/purchase.event";

export default class ExtendedAnalyticsBingAdsPlugin extends BaseExtendedAnalyticsPlugin {
    init() {
        super.init().then(() => {
            this.setBingConsentMode();
            this.registerDefaultEvents();
            this.handleEvents();
        });
    }

    registerDefaultEvents() {
        this.registerEvent(AddToCartEvent);
        this.registerEvent(ConversionEvent);
        this.registerEvent(ViewCategoryEvent);
        this.registerEvent(ViewHomeEvent);
        this.registerEvent(ViewProductEvent);
        this.registerEvent(ViewSearchResultsEvent);
        this.registerEvent(PurchaseEvent);
    }

    setBingConsentMode(){
        window.uetq.push('consent', 'update', {
            'ad_storage': 'granted'
        });
    }

}