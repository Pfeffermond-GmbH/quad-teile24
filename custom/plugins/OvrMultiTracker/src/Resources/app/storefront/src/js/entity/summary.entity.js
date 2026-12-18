export default class SummaryEntity {
    constructor(data) {
        this.numItems = data.numItems;
        this.value = data.value;
        this.currency = data.currency;
        this.products = data.products;
        this.category = data.category;
        this.searchString = data.searchString;
        this.transactionId = data.transactionId;
        this.shipping = data.shipping;
        this.tax = data.tax;
        this.promotionCode = data.promotionCode;
        this.promotionDiscount = data.promotionDiscount;
    }
}
