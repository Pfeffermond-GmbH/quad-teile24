/**
 * Fills the personal data of the logged in customer (initials, first name, email)
 * into the header. The header is cached for all customers alike (ESI), so the
 * data is fetched from an uncached endpoint instead of being rendered by Twig.
 */
export default class ZenAccountInfoPlugin extends window.PluginBaseClass {

    static options = {
        url: '',
        fieldSelector: '[data-zen-account-info-field]',
        loadedClass: 'has-account-info',
    };

    init() {
        if (!this.options.url) return;

        this._fetchAccountInfo().then((info) => {
            if (!info) return;

            this._fillFields(info);
            this.el.classList.add(this.options.loadedClass);
        });
    }

    /**
     * Fetches the data once per page view, shared by all plugin instances
     *
     * @returns {Promise<Object|null>}
     */
    _fetchAccountInfo() {
        if (!ZenAccountInfoPlugin._request) {
            ZenAccountInfoPlugin._request = fetch(this.options.url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            })
                .then((response) => (response.status === 200 ? response.json() : null))
                .catch(() => null);
        }

        return ZenAccountInfoPlugin._request;
    }

    /**
     * @param {Object} info
     */
    _fillFields(info) {
        document.querySelectorAll(this.options.fieldSelector).forEach((field) => {
            const value = info[field.dataset.zenAccountInfoField];

            if (typeof value === 'string') {
                field.textContent = value;
            }
        });
    }
}
