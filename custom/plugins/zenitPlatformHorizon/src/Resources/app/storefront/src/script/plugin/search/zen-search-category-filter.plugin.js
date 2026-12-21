export default class ZenSearchCategoryFilterPlugin extends window.PluginBaseClass {

    static options = {
        /**
         * CSS selector for the form
         *
         * @type {String}
         */
        formSelector: '.js-search-form',

        /**
         * CSS selector for the search suggest all result button
         *
         * @type {String}
         */
        allResultsBtnSelector: '.search-suggest-total-link',

        /**
         * CSS selector for the dropdown toggle btn
         *
         * @type {String}
         */
        dropdownTriggerSelector: '.js-search-category-toggle-btn',

        /**
         * CSS selector for the dropdown toggle btn
         *
         * @type {String}
         */
        dropdownTriggerTextSelector: '.js-search-category-toggle-btn-text',

        /**
         * CSS selector for the active category indicator
         *
         * @type {String}
         */
        indicatorSelector: '.js-search-category-indicator',

        /**
         * CSS selector for the dropdown
         *
         * @type {String}
         */
        dropdownSelector: '.js-search-category-dropdown-list',

        /**
         * CSS selector for the dropdown items
         *
         * @type {String}
         */
        buttonsSelector: '.js-search-category-item',

        /**
         * CSS selector for the hidden input
         *
         * @type {String}
         */
        hiddenInputSelector: '.js-search-selected-cat',

        /**
         * CSS selector for the search input
         *
         * @type {String}
         */
        inputSelector: 'input.form-control',

        /**
         * CSS class for the hidden state
         *
         * @type {String}
         */
        hiddenClass: 'd-none',

    }

    init() {
        const opts = this.options;

        // aktuelle Kategorie-ID (persistenter Status)
        this._selectedCatId = '';

        this._dropdownTrigger = this.el.querySelector(opts.dropdownTriggerSelector);
        this._dropdownTriggerText = this.el.querySelector(opts.dropdownTriggerTextSelector);
        this._dropdownTriggerIndicator = this.el.querySelector(opts.indicatorSelector);
        this._buttons = this.el.querySelectorAll(opts.buttonsSelector);
        this._hiddenInputField = this.el.querySelector(opts.hiddenInputSelector);
        this._inputField = this.el.querySelector(opts.inputSelector);
        this._form = this.el.closest(opts.formSelector);

        if (
            !this._dropdownTrigger ||
            !this._dropdownTriggerText ||
            !this._dropdownTriggerIndicator ||
            !this._buttons.length ||
            !this._hiddenInputField ||
            !this._inputField ||
            !this._form
        ) {
            return;
        }

        this._searchWidgetPlugin = window.PluginManager.getPluginInstanceFromElement(this._form, 'SearchWidget');

        if (!this._searchWidgetPlugin) return;

        this._registerEvents();
    }

    /**
     * Register events to handle the search parameter updates
     * by clicking a dropdown button or on after suggest event
     * @private
     */
    _registerEvents() {
        this._buttons.forEach(button => {
            button.addEventListener('click', this._onClickButton.bind(this, button));
        });

        this._searchWidgetPlugin.$emitter.subscribe('afterSuggest.ZenSearchCategoryFilterPlugin', this._updateAllResultsBtn.bind(this));
    }

    _onClickButton(button) {
        this._selectedCatId = button.dataset.catId;

        // update dropdown
        this._updateDropdown(button);

        // update search parameters
        this._updateInput();
        this._updateDataUrl();
        this._updateAllResultsBtn();

        // close dropdown
        this._closeDropdown();
        
        this._focusInput();

        // trigger suggest search
        if (this._searchWidgetPlugin) {
            this._searchWidgetPlugin._handleInputEvent();
        }
    }

    _updateDropdown(button) {
        const opts = this.options;
        
        // active styling
        this._buttons.forEach(b => b.classList.remove('active'));
        button.classList.add('active');

        // change dropdown trigger text
        this._dropdownTriggerText.textContent = button.textContent;

        if (this._selectedCatId) {
            this._dropdownTriggerIndicator.classList.remove(opts.hiddenClass);
        } else {
            this._dropdownTriggerIndicator.classList.add(opts.hiddenClass);
        }
    }

    _updateInput() {
        if (this._selectedCatId) {
            this._hiddenInputField.value = this._selectedCatId;
        } else {
            this._hiddenInputField.value = '';
        }
    }

    _updateDataUrl() {
        const formDataUrl = this._form.getAttribute('data-url') || '/suggest?search=';
        const newFormDataUrl = this._insertCatIntoUrl(formDataUrl, this._selectedCatId);
        this._form.setAttribute('data-url', newFormDataUrl);

        // overwrite searchWidgetPlugin url if it exists
        if (this._searchWidgetPlugin) {
            this._searchWidgetPlugin._url = newFormDataUrl;
        }
    }

    _updateAllResultsBtn() {
        const opts = this.options;

        if (!this._selectedCatId) return;

        this._allResultsBtn = this.el.querySelector(opts.allResultsBtnSelector);
        if (!this._allResultsBtn) return;

        const allResultsBtnHref = this._allResultsBtn.getAttribute('href');
        const newAllResultsBtnHref = this._insertCatIntoUrl(allResultsBtnHref, this._selectedCatId);
        this._allResultsBtn.setAttribute('href', newAllResultsBtnHref);
    }

    _closeDropdown() {
        const dropdownInstance = bootstrap.Dropdown.getInstance(this._dropdownTrigger);
        if (dropdownInstance) dropdownInstance.hide();
    }

    _focusInput() {
        this._inputField.focus();
    }

    _insertCatIntoUrl(url, catId) {
        if (!catId) {
            return url.replace(/([?&])cat=[^&]*&?/, '$1').replace('&&', '&').replace('?&', '?');
        }

        if (url.includes('cat=')) {
            return url.replace(/cat=[^&]*/, `cat=${catId}`);
        }

        const searchIndex = url.indexOf('?search=');
        if (searchIndex !== -1) {
            return url.replace('?search=', `?cat=${catId}&search=`);
        }

        const searchAmpIndex = url.indexOf('&search=');
        if (searchAmpIndex !== -1) {
            return url.replace('&search=', `&cat=${catId}&search=`);
        }

        return url + (url.includes('?') ? '&' : '?') + `cat=${catId}&search=`;
    }
}

