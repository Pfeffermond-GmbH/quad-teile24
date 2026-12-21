export default class ZenExpandableCategoryNavigationPlugin extends window.PluginBaseClass {

    static options = {
        parentNodeSelector: '.category-navigation-entry',
        navigationLinkSelector: '.category-navigation-link',
        expandedClass: 'is-expanded',
    };

    init() {
        const opts = this.options;

        this._parentNode = this.el.closest(opts.parentNodeSelector);
        if (!this._parentNode) return;

        const targetSelector = this.el.getAttribute('href');
        if (!targetSelector) return;

        try {
            this._target = this._parentNode.querySelector(targetSelector);
        } catch {
            return;
        }
        if (!this._target) return;

        this._navigationLink = this._parentNode.querySelector(opts.navigationLinkSelector);
        if (!this._navigationLink) return;

        this._registerEvents();
    }

    _registerEvents() {
        const opts = this.options;
        const hiddenEvent = 'hide.bs.collapse';
        const shownEvent = 'show.bs.collapse';

        this._target.addEventListener(hiddenEvent, (event) => {
            event.stopImmediatePropagation();
            this._navigationLink.classList.remove(opts.expandedClass);
        });

        this._target.addEventListener(shownEvent, (event) => {
            event.stopImmediatePropagation();
            this._navigationLink.classList.add(opts.expandedClass);
        });
    }
}
