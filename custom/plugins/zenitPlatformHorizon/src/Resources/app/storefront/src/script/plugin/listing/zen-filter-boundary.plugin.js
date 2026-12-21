export default class ZenFilterBoundaryPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * boundary selector
         *
         * @type {String}
         */
        filterDropdownSelector: '.dropdown .filter-panel-item-toggle',

        /**
         * boundary selector
         *
         * @type {String}
         */
        boundarySelector: '.page-wrapper',

    };

    init() {
        this._setCustomBoundary();
    }

    /**
     * sets custom boundary to prevent cut off of dropdowns due to boxed style layouts
     *
     * @returns {void}
     */
    _setCustomBoundary() {
        const opts = this.options;

        this._filterDropdownElements = document.querySelectorAll(opts.filterDropdownSelector);

        this._customBoundary = document.querySelector(opts.boundarySelector);

        if (this._filterDropdownElements.length === 0 || !this._customBoundary) {
            return;
        }

        this._filterDropdownElements.forEach(dropdown => {
            new bootstrap.Dropdown(dropdown, {
                boundary: this._customBoundary
            });
        });
    }
}
