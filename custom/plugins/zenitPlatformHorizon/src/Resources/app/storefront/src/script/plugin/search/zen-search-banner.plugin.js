export default class ZenSearchBannerPlugin extends window.PluginBaseClass {

    static options = {
        maxParentClass: 'cms-block',
    };

    init() {
        this._setOverflow();
    }

    /**
     * Sets overflow to visible for each element of the search banner.
     * Is needed to prevent cut off of the suggest search
     *
     * @private
     */
    _setOverflow() {
        const opts = this.options;
        let currentElement = this.el.parentElement;

        while (currentElement) {
            if (getComputedStyle(currentElement).overflow === 'hidden') {
                currentElement.style.overflow = 'visible';
            }

            if (currentElement.classList.contains(opts.maxParentClass)) {
                currentElement.style.position = 'relative';
                currentElement.style.zIndex = '1';

                break;
            }

            currentElement = currentElement.parentElement;
        }
    }
}
