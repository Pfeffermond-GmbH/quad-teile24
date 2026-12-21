import DeviceDetection from 'src/helper/device-detection.helper';

export default class ZenHeaderTooltipsPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * Placement of Tooltips
         *
         * @type {String}
         */
        tooltipPlacement: 'top',

        /**
         * Tooltips Selector
         *
         * @type {String}
         */
        tooltipElementSelector: '[data-zen-tooltip-title]',
        tooltipElementAttr: 'data-zen-tooltip-title',
    };

    init() {
        const opts = this.options;

        this._tooltipElements = document.querySelectorAll(opts.tooltipElementSelector);
        if (this._tooltipElements.length === 0) return;

        this._showTooltips(this._tooltipElements, opts.tooltipPlacement);
        this._preventTooltips(this._tooltipElements);
    }

    _showTooltips(tooltips, position) {
        const opts = this.options;

        tooltips.forEach(element => {
            const tooltipTitle = element.getAttribute(opts.tooltipElementAttr) ? element.getAttribute(opts.tooltipElementAttr) : element.getAttribute('title');

            if (!DeviceDetection.isTouchDevice() && tooltipTitle) {
                element.addEventListener('show.bs.tooltip', () => {
                    const headerActionsBtn = element.querySelectorAll('.header-actions-btn');
                    headerActionsBtn.forEach(element => {
                        this._removeTitle(element);
                    });
                });

                element.addEventListener('hide.bs.tooltip', () => {
                    const headerActionsBtn = element.querySelectorAll('.header-actions-btn');
                    headerActionsBtn.forEach(element => {
                        this._restoreTitle(element);
                    });
                });

                return new bootstrap.Tooltip(element, {
                    title: tooltipTitle,
                    trigger: 'hover',
                    placement: position,
                    container: 'header',
                    delay: { "show": 300, "hide": 100 }
                });
            }
        });
    }

    _preventTooltips(tooltips) {
        tooltips.forEach(element => {
            const dropdowns = element.querySelectorAll('.dropdown');
            if (!dropdowns.length) return;

            dropdowns.forEach(dropdown => {
                dropdown.addEventListener('show.bs.dropdown', () => {
                    this._disableTooltip(element);
                });

                dropdown.addEventListener('hide.bs.dropdown', () => {
                    this._enableTooltip(element);
                });
            });
        });
    }

    _removeTitle(element) {
        const title = element.getAttribute('title');
        if (!title) return;

        element.setAttribute('data-zen-original-title', title);
        element.removeAttribute('title');
    }

    _restoreTitle(element) {
        const title = element.getAttribute('data-zen-original-title');
        if (!title) return;

        element.setAttribute('title', title);
        element.removeAttribute('data-zen-original-title');
    }

    _disableTooltip(element) {
        const tooltipInstance = bootstrap.Tooltip.getInstance(element);
        if (tooltipInstance) {
            tooltipInstance.hide();
            tooltipInstance.disable();
        }
    }

    _enableTooltip(element) {
        const tooltipInstance = bootstrap.Tooltip.getInstance(element);
        if (tooltipInstance) {
            tooltipInstance.enable();
        }
    }
}
