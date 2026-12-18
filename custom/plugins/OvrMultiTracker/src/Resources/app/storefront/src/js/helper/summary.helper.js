import DomAccessHelper from 'src/helper/dom-access.helper';
import ProductHelper from "./product.helper";
import SummaryEntity from "../entity/summary.entity";

export default class SummaryHelper {
    static getSummary(node){
        if(!node){
            node = document;
        }
        let products = ProductHelper.getProductsFromDom(node);
        let dataElement = DomAccessHelper.querySelector(node, '.extended-analytics-summary', false);
        if(!dataElement){
            return null;
        }
        return new SummaryEntity({
            products: products,
            numItems: DomAccessHelper.getDataAttribute(dataElement, 'num-items'),
            value: DomAccessHelper.getDataAttribute(dataElement, 'value'),
            currency: DomAccessHelper.getDataAttribute(dataElement, 'currency'),
            category: DomAccessHelper.getDataAttribute(dataElement, 'category'),
            searchString: DomAccessHelper.getDataAttribute(dataElement, 'search-string'),
            transactionId: DomAccessHelper.getDataAttribute(dataElement, 'transaction-id'),
            shipping: DomAccessHelper.getDataAttribute(dataElement, 'shipping'),
            tax: DomAccessHelper.getDataAttribute(dataElement, 'tax'),
            promotionCode: DomAccessHelper.getDataAttribute(dataElement, 'promotion-code'),
            promotionDiscount: DomAccessHelper.getDataAttribute(dataElement, 'promotion-discount'),
        })
    }
}
