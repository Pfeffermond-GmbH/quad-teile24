export default class ZenListingColumnsPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * listing cols selector
         */
        listingColsSelector: '.cms-listing-col',

        /**
         * custom fields cols list
         */
        customFieldsCols: '',

        /**
         * theme config cols list
         */
        themeConfigCols: ''
    };

    init() {
        const opts = this.options;

        if (!opts.customFieldsCols || !opts.themeConfigCols) {
            return;
        }

        this._registerEvents();
    }

    _registerEvents() {
        const listingPlugin = window.PluginManager.getPluginInstanceFromElement(this.el, 'Listing');

        listingPlugin.$emitter.subscribe('Listing/afterRenderResponse.ZenListingColumnsPlugin', () => {
            this._changeClasses();
        })
    }

    _changeClasses() {
        const cols = document.querySelectorAll(this.options.listingColsSelector);

        if (cols) {
            cols.forEach(element => {
                element.classList.remove(...this.options.themeConfigCols);
                element.classList.add(...this.options.customFieldsCols);
            });
        }

        this.$emitter.publish('changeClasses');
    }
}
