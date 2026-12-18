export default class ProductEntity {
    constructor(data) {
        this.number = data.number;
        this.price = data.price;
        this.currency = data.currency;
        this.name = data.name;
        this.quantity = data.quantity;
        this.brand = data.brand;
        this.categories = data.categories;
        this.variant = data.variant;
        this.index = data.index;
        this.list = data.list;
        this.value = this.price * this.quantity;
    }

    facebookPixel() {
        let contents = [];
        contents.push({
            'id': this.number,
            'quantity': this.quantity
        });
        let value = this.price * this.quantity;

        return {
            'content_ids': [this.number],
            'content_name': this.name,
            'content_type': 'product',
            'contents': contents,
            'currency': this.currency,
            'value': value
        };
    }

    googleAds() {
        return {
            'id': this.number,
            'google_business_vertical': 'retail'
        }
    }

    bingAds() {
        return this.number;
    }

    googleAnalyticsFour() {
        return {
            'item_id': this.number,
            'item_name': this.name,
            'item_brand': this.brand,
            'item_variant': this.variant,
            'item_category': this.categories[0],
            'item_category2': this.categories[1],
            'item_category3': this.categories[2],
            'item_category4': this.categories[3],
            'item_category5': this.categories[4],
            'quantity': this.quantity,
            'price': this.price,
            'currency': this.currency,
            'item_list_name': this.list,
            'index': this.index
        };
    }

    googleUniversalAnalytics() {
        let category = this.categories[0];
        for(let i = 1; i <= 4; i++){
            if(this.categories[i] !== ''){
                category += '/' + this.categories[i];
            }
        }
        return {
            'id': this.number,
            'name': this.name,
            'brand': this.brand,
            'category': category,
            'list_name': this.list,
            'list_position': this.index,
            'price': this.price,
            'quantity': this.quantity,
            'variant': this.variant
        }
    }


}
