export default class ZenPromotionAutoSubmitPlugin extends window.PluginBaseClass {

    static options = {
        addPromotionFormAction: '/checkout/promotion/add'
    };

    init() {
        this._isFormSubmitted = false;

        this._registerEvents();
    }

    _registerEvents() {
        this.el.addEventListener('change', this._onChange.bind(this));
        this.el.form?.addEventListener('submit', this._onSubmit.bind(this));
    }

    _onChange() {
        this._isFormSubmitted = false;

        // Enter fires 'change' right before the form's own 'submit' in the same task, so the check is deferred
        // to the next task to avoid submitting the promotion twice
        window.setTimeout(() => {
            if (this._isFormSubmitted) {
                return;
            }

            this.submitPromotion();
        }, 0);
    }

    _onSubmit() {
        this._isFormSubmitted = true;
    }

    submitPromotion() {
        const promotionForm = this.getPromotionForm();

        if (promotionForm) {
            promotionForm.requestSubmit();
        }
    }

    getPromotionForm() {
        const promotionForm = this.el.closest('form');

        if (promotionForm && promotionForm.action.includes(this.options.addPromotionFormAction)) {
            return promotionForm;
        }

        return null;
    }
}
