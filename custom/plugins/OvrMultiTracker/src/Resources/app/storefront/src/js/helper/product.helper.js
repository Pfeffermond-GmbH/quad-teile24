import DomAccessHelper from 'src/helper/dom-access.helper';
import ProductEntity from "../entity/product.entity";
import ProductCollection from "../entity/product.collection";

export default class ProductHelper {
    static getProductsFromDom(node) {
        if (!node) {
            node = document;
        }
        const dataElements = DomAccessHelper.querySelectorAll(node, '.extended-analytics-product', false);
        if (!dataElements) {
            return new ProductCollection([]);
        }

        const products = [];
        dataElements.forEach(itemEl => {
            products.push(this._getEntity(itemEl));
        });
        return new ProductCollection(products);
    }

    static getProductFromDom(node) {
        const dataElement = DomAccessHelper.querySelector(node, '.extended-analytics-product', false);
        if(!dataElement){
            return null;
        }
        return this._getEntity(dataElement);
    }

    static getProductByNumber(number) {
        let node = DomAccessHelper.querySelector(document, '.extended-analytics-product[data-number="' + number + '"]', false);
        if(!node){
            return;
        }
        return this._getEntity(node);
    }

    static _getEntity(dataElement) {
        return new ProductEntity(
            {
                number: DomAccessHelper.getDataAttribute(dataElement, 'number'),
                name: DomAccessHelper.getDataAttribute(dataElement, 'name'),
                brand: DomAccessHelper.getDataAttribute(dataElement, 'brand'),
                index: DomAccessHelper.getDataAttribute(dataElement, 'index'),
                list: DomAccessHelper.getDataAttribute(dataElement, 'list'),
                quantity: DomAccessHelper.getDataAttribute(dataElement, 'quantity'),
                categories: [
                    DomAccessHelper.getDataAttribute(dataElement, 'category'),
                    DomAccessHelper.getDataAttribute(dataElement, 'category2'),
                    DomAccessHelper.getDataAttribute(dataElement, 'category3'),
                    DomAccessHelper.getDataAttribute(dataElement, 'category4'),
                    DomAccessHelper.getDataAttribute(dataElement, 'category5'),
                ],
                variant: DomAccessHelper.getDataAttribute(dataElement, 'variant'),
                price: DomAccessHelper.getDataAttribute(dataElement, 'price'),
                currency: DomAccessHelper.getDataAttribute(dataElement, 'currency'),
            }
        );
    }
}
