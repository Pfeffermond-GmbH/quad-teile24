import Debouncer from 'src/helper/debouncer.helper';

export default class ZenNewsletterAdditionalsPlugin extends window.PluginBaseClass {

    static options = {
        newsletterInputSelector: '#zen-footer-form-newsletter-email',
        newsletterAdditionalsSelector: '.footer-column-newsletter-additional',
        selectableElementsSelector: 'a, input, button',
        hiddenClass: 'js-hidden',

        /**
         * debounce time
         */
        scrollDebounceTime: 500,
    };

    init() {
        const opts = this.options;

        this._newsletterfield = this.el.querySelector(opts.newsletterInputSelector);
        this._additionals = this.el.querySelectorAll(opts.newsletterAdditionalsSelector);

        // early exits
        if (!this._newsletterfield || this._additionals.length === 0) {
            return;
        }

        this._additionals.forEach(element => {
            element.classList.add(opts.hiddenClass);
        })

        this._initAccessibilityTweaks('hide');

        this._registerEvents();
    }

    _registerEvents() {
        const opts = this.options;

        this._debounceShowHideContent = Debouncer.debounce(this._showHideContent.bind(this), opts.scrollDebounceTime);
        this._newsletterfield.addEventListener('input', this._debounceShowHideContent, false);

        this.$emitter.publish('onRegisterEvents');
    }

    _showHideContent(event) {
        const opts = this.options,
            valLength = event.target.value.length;

        if (this._additionals) {
            this._additionals.forEach(element => {
                element.classList.toggle(opts.hiddenClass, valLength <= 0);
            })
        }

        const action = valLength <= 0 ? 'hide' : 'show';
        this._initAccessibilityTweaks(action);

        this.$emitter.publish('onShowHideContent');
    }

    /**
     * Initializes some accessibility improvements.
     *
     * @param {String} action
     * @private
     */
    _initAccessibilityTweaks(action) {
        const opts = this.options;
        let selectableElements = [];

        if (this._additionals) {
            this._additionals.forEach(element => {
                const elements = element.querySelectorAll(opts.selectableElementsSelector)
                if (elements && elements.length) {
                    selectableElements.push(...elements);
                }
            })
        }

        // Hide selectable elements from screen readers.
        selectableElements.forEach(element => {
            element.setAttribute('tabindex', action === 'hide' ? '-1' : '0');
        })
    }
}
