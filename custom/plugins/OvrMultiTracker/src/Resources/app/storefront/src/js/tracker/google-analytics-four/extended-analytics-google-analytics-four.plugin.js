import BaseExtendedAnalyticsPlugin from "../base-extended-analytics.plugin";

import ViewItemEvent from './events/view-item.event';
import ViewItemListEvent from "./events/view-item-list.event";
import LoginEvent from "./events/login.event";
import SelectItemEvent from "./events/select-item.event";
import AddToCartEvent from "./events/add-to-cart.event";
import RemoveFromCartEvent from "./events/remove-from-cart-extension.event";
import BeginCheckoutCartEvent from "./events/begin-checkout-cart.event";
import BeginCheckoutEvent from "./events/begin-checkout-offcanvas.event";
import PurchaseEvent from "./events/purchase.event";
import SignUpEvent from "./events/signup.event";
import ViewSearchEvent from "./events/view-search.event";
import SearchAjaxEvent from "./events/search-ajax.event";
import AddToWishlistEvent from "./events/add-to-wishlist.event";
import ViewCartEvent from "./events/view-cart.event";


export default class ExtendedAnalyticsGoogleAnalyticsFourPlugin extends BaseExtendedAnalyticsPlugin {
    init() {
        if (window.ovrMultiTrackerGoogleConsentModeAlwaysLoad) {
            super.init({gtag: true, googleConsentMode: true}).then(() => {
                this.setGoogleConsentMode();
            });
            this.registerDefaultEvents();
            this.handleEvents();
        } else {
            super.init({gtag: true}).then(() => {
                this.registerDefaultEvents();
                this.handleEvents();
                this.setGoogleConsentMode();
            });
        }
    }

    registerDefaultEvents() {
        // Event extensions
        this.registerEvent(ViewItemEvent);
        this.registerEvent(ViewItemListEvent);
        this.registerEvent(AddToCartEvent);
        this.registerEvent(RemoveFromCartEvent);
        this.registerEvent(BeginCheckoutCartEvent);
        this.registerEvent(BeginCheckoutEvent);
        this.registerEvent(PurchaseEvent);
        this.registerEvent(LoginEvent);
        this.registerEvent(SignUpEvent);
        this.registerEvent(ViewSearchEvent);
        this.registerEvent(SearchAjaxEvent);
        this.registerEvent(AddToWishlistEvent);
        this.registerEvent(ViewCartEvent);


        // New Events
        this.registerEvent(SelectItemEvent);
    }

    setGoogleConsentMode() {
        gtag('consent', 'update', {
            'analytics_storage': 'granted',
        });
    }
}
