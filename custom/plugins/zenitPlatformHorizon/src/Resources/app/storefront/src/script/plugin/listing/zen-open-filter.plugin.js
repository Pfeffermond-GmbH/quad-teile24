export default class ZenOpenFilterPlugin extends window.PluginBaseClass {

    static options = {
        /**
         * number of elements
         */
        elements: null,

        filterPanelItemSelector: '.filter-panel-item',
        filterToggleSelector: '.filter-panel-item-toggle',
        filterDropdownSelector: '.filter-panel-item-dropdown'

    };

    init() {
        this._filterPanels = this.el.querySelectorAll(this.options.filterPanelItemSelector);

        if (!this._filterPanels) return;

        this._openFilterPanel();
    }

    _openFilterPanel() {
        const filterPanels = this._filterPanels;
        let i = 0;

        filterPanels.forEach(filterPanel => {
            const elementsCount = this.options.elements;

            if (elementsCount === "" || i < parseInt(elementsCount, 10)) {
                const toggle = filterPanel.querySelector(this.options.filterToggleSelector);
                const dropdown = filterPanel.querySelector(this.options.filterDropdownSelector);

                if (!toggle) return;

                toggle.setAttribute('aria-expanded', 'true');
                dropdown.classList.add('show');
            }

            i++;
        });

        this.$emitter.publish('onOpenFilterPanel');
    }
}
