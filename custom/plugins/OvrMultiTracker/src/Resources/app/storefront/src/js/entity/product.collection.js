export default class ProductCollection {
    constructor(products) {
        this.products = products;
    }

    facebookPixel(){
        let contents = [];
        let contentIds = [];
        this.products.forEach(product => {
            contents = contents.concat(product.facebookPixel().contents);
            contentIds = contentIds.concat(product.facebookPixel().content_ids)
        });

        return {
            'contentIds': contentIds,
            'contents': contents
        };
    }

    googleAnalyticsFour(){
        return {
            products: this.products.map(p => p.googleAnalyticsFour()),
            currency: window.currency,
            value: this.products.reduce(((acc, curr) => acc + curr.value), 0),
            itemListName: this.products.length ? this.products[0].list : ''
        };
    }

    googleUniversalAnalytics(){
        return {
            products: this.products.map(p => p.googleUniversalAnalytics()),
            currency: window.currency,
            value: this.products.reduce(((acc, curr) => acc + curr.value), 0)
        };
    }

    googleAds(){
        return {
            products: this.products.map(p => p.googleAds())
        };
    }

    bingAds(){
        return {
            products: this.products.map(p => p.bingAds())
        };
    }

    empty(){
        return (this.products.length === 0);
    }
}
