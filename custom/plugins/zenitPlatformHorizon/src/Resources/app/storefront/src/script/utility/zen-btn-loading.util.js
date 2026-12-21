const SUBMIT_BUTTON_SELECTOR = 'button[type=submit]';
const RING_CLASS = 'zen-btn-loading-ring';
const INDICATOR_POSITION_BEFORE = 'before';

// SVG ring with animated stroke-dasharray
const RING_TEMPLATE = `<svg class="${RING_CLASS}" aria-hidden="true" focusable="false"><rect /></svg>`;

/**
 * keeps the button label visible while a loading indicator is shown.
 *
 *
 * IMPORTANT: init() must run during bundle evaluation (called in main.js). This is guaranteed
 * to happen before the plugin options are parsed, because the storefront calls
 * `PluginManager.initializePlugins()` on DOMContentLoaded.
 */
export default class ZenBtnLoadingUtil {

    static init() {
        ZenBtnLoadingUtil.apply();
    }

    /**
     * Idempotent - can be called again for ajax-injected content if ever needed.
     */
    static apply() {
        ZenBtnLoadingUtil._applyIndicatorPosition('form-submit-loader', 'indicatorPosition');
        ZenBtnLoadingUtil._applyIndicatorPosition('form-handler', 'loadingIndicatorPosition');
        ZenBtnLoadingUtil._injectRings();
    }

    /**
     * @param {string} dashedPluginName
     * @param {string} optionName
     * @private
     */
    static _applyIndicatorPosition(dashedPluginName, optionName) {
        const optionsAttribute = `data-${dashedPluginName}-options`;

        document.querySelectorAll(`[data-${dashedPluginName}]`).forEach((el) => {
            let options = {};
            const existingOptions = el.getAttribute(optionsAttribute);

            if (existingOptions) {
                try {
                    options = JSON.parse(existingOptions);
                } catch {
                    // leave broken template-defined attributes untouched - the plugin will report them
                    return;
                }
            }

            // template-defined options win
            if (options[optionName] === undefined) {
                options[optionName] = INDICATOR_POSITION_BEFORE;
                el.setAttribute(optionsAttribute, JSON.stringify(options));
            }
        });
    }

    /**
     * Injects the ring into every submit button once - it stays hidden via CSS until the
     * core util marks the button with its loading class.
     * @private
     */
    static _injectRings() {
        document.querySelectorAll(SUBMIT_BUTTON_SELECTOR).forEach((button) => {
            if (!button.querySelector(`:scope > .${RING_CLASS}`)) {
                button.insertAdjacentHTML('beforeend', RING_TEMPLATE);
            }
        });
    }
}