export default class ZenOpenFilterPlugin extends window.PluginBaseClass {

    static options = {
        elements: null,
        filterPanelItemSelector: '.filter-panel-item',
        filterToggleSelector: '.filter-panel-item-toggle',
        filterDropdownSelector: '.filter-panel-item-dropdown',
        disableEmptyFilter: null,
        hideEmptyFilter: null
    };

    init() {
        const filterPanels = this.el.querySelectorAll(this.options.filterPanelItemSelector);
        if (!filterPanels.length) return;

        // Open all filter panels initially.
        // In most cases the page is not loaded with preselected filters,
        // therefore showing all filters expanded provides a consistent initial layout.
        // If Shopware later disables a filter group (e.g. because of active filters),
        // the MutationObserver will react and update the UI accordingly.
        this._toggleFilterPanel();

        // Register observers for filter state changes.
        // This is required because Shopware updates the disabled state of filters
        // asynchronously after the initial page render.
        if (this.options.disableEmptyFilter) {
            this._registerEvents();
        }
    }

    _registerEvents() {
        this._observeFilterState();
    }

    /**
     * Observe changes to the disabled state of filter groups.
     *
     * Shopware applies the "disabled" state to filter groups asynchronously
     * after the initial page render and after filter interactions.
     * Unfortunately Shopware does not expose an event for this state change.
     *
     * Therefore we observe the filter toggle elements directly using a
     * MutationObserver. Whenever the "disabled" attribute changes,
     * we update the UI accordingly:
     *
     * - hideEmptyFilter = true  → collapse disabled filter groups
     * - hideEmptyFilter = false → disable individual filter options manually
     *
     * Only the filter toggles are observed (not the entire subtree) to avoid
     * unnecessary observer triggers and potential loops when checkboxes are
     * disabled programmatically.
     */
    _observeFilterState() {
        this._scheduled = false;

        const scheduleUpdate = () => {
            if (this._scheduled) return;
            this._scheduled = true;

            requestAnimationFrame(() => {
                this._scheduled = false;

                if (this.options.hideEmptyFilter) {
                    this._toggleFilterPanel();
                } else {
                    this._disableInactiveFilterOptions();
                }
            });
        };

        // Observe only the filter toggle elements.
        // This avoids triggering the observer when checkbox states are changed
        // programmatically inside the filter panel.
        const toggles = this.el.querySelectorAll(this.options.filterToggleSelector);
        if (!toggles.length) return;

        // cleanup old observers (in case of re-init / rerender)
        if (this._filterObservers?.length) {
            this._filterObservers.forEach(o => o.disconnect());
        }
        this._filterObservers = [];

        toggles.forEach((toggle) => {
            const obs = new MutationObserver(scheduleUpdate);

            obs.observe(toggle, {
                subtree: false,
                attributes: true,
                attributeFilter: ['disabled'],
            });

            this._filterObservers.push(obs);
        });
    }

    _toggleFilterPanel() {
        const filterPanels = this.el.querySelectorAll(this.options.filterPanelItemSelector);
        let i = 0;

        // No value / empty / null = no limit, open all filters.
        // theme_config() returns null (not "") once an empty text field has
        // been persisted via the theme configuration, so a strict "" check is
        // not reliable here.
        const limit = parseInt(this.options.elements, 10);
        const hasLimit = Number.isFinite(limit);

        // The sidebar filter panel is reused as the source for the mobile filter
        // offcanvas (below the "lg" breakpoint Shopware copies this panel into an
        // offcanvas and re-initializes the plugins on the copy). The "filters
        // open" feature is meant for the desktop sidebar only, so keep the filters
        // collapsed when this instance runs inside the offcanvas.
        const inOffcanvas = !!this.el.closest('.offcanvas-filter');

        filterPanels.forEach(filterPanel => {
            if (!hasLimit || i < limit) {
                const toggle = filterPanel.querySelector(this.options.filterToggleSelector);
                const dropdown = filterPanel.querySelector(this.options.filterDropdownSelector);

                if (!toggle || !dropdown ) return;

                const isDisabled =
                    toggle.classList.contains('disabled') ||
                    toggle.hasAttribute('disabled') ||
                    toggle.getAttribute('aria-disabled') === 'true';

                if (inOffcanvas || (this.options.disableEmptyFilter && this.options.hideEmptyFilter && isDisabled))  {
                    toggle.setAttribute('aria-expanded', 'false');
                    dropdown.classList.remove('show');
                } else {
                    toggle.setAttribute('aria-expanded', 'true');
                    dropdown.classList.add('show');
                }
            }

            i++;
        });

        this.$emitter.publish('onOpenFilterPanel');
    }

    /**
     * Disables inactive filter options
     */
    _disableInactiveFilterOptions() {
        const panels = this.el.querySelectorAll(this.options.filterPanelItemSelector);
        if (!panels?.length) return;

        panels.forEach((panel) => {
            const toggle = panel.querySelector(this.options.filterToggleSelector);
            if (!toggle) return;

            const isDisabled =
                toggle.classList.contains('disabled') ||
                toggle.hasAttribute('disabled') ||
                toggle.getAttribute('aria-disabled') === 'true';

            if (!isDisabled) return;

            const multiSelectEl = panel.classList.contains('filter-multi-select')
                ? panel
                : null;

            if (!multiSelectEl) return;

            const instance = window.PluginManager.getPluginInstancesFromElement(multiSelectEl);

            const instancePlugin =
                instance.get('FilterMultiSelect') ||
                instance.get('FilterPropertySelect');
            if (!instancePlugin) return;

            const checkboxSelector = instancePlugin.options.checkboxSelector || '.filter-multi-select-checkbox';
            const checkboxes = multiSelectEl.querySelectorAll(checkboxSelector);

            checkboxes.forEach((checkbox) => {
                if (checkbox.checked) return;

                if (typeof instancePlugin.disableOption === 'function') {
                    instancePlugin.disableOption(checkbox);
                }
            });
        });
    }
}
