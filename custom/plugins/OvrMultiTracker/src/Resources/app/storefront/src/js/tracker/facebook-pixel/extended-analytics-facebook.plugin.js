import BaseExtendedAnalyticsPlugin from "../base-extended-analytics.plugin";
import AddToCartEvent from "./events/add-to-cart.event";
import AddToWishlistEvent from "./events/add-to-wishlist.event";
import CustomizeProductEvent from "./events/customize-product.event";
import CompleteRegistrationEvent from "./events/complete-registration.event";
import InitiateCheckoutOffcanvasEvent from "./events/initiate-checkout-offcanvas.event";
import PurchaseEvent from "./events/purchase.event";
import SearchEvent from "./events/search.event";
import InitiateCheckoutCartEvent from "./events/initiate-checkout-cart.event";
import ViewContentEvent from "./events/view-content.event";

export default class ExtendedAnalyticsFacebookPlugin extends BaseExtendedAnalyticsPlugin {

    init() {
        super.init().then(() => {
            this.registerDefaultEvents();
            this.handleEvents();
        });
    }

    registerDefaultEvents() {
        this.registerEvent(AddToCartEvent);
        this.registerEvent(AddToWishlistEvent);
        this.registerEvent(CustomizeProductEvent);
        this.registerEvent(CompleteRegistrationEvent);
        this.registerEvent(InitiateCheckoutOffcanvasEvent);
        this.registerEvent(InitiateCheckoutCartEvent);
        this.registerEvent(PurchaseEvent);
        this.registerEvent(SearchEvent);
        this.registerEvent(ViewContentEvent);
    }
}