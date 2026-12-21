import deepmerge from 'deepmerge';
import { tns } from 'tiny-slider';
import ViewportDetection from 'src/helper/viewport-detection.helper';
import BaseSliderPlugin from 'src/plugin/slider/base-slider.plugin';
import SliderSettingsHelper from 'src/plugin/slider/helper/slider-settings.helper';

/**
 * Base slider that is only active in the configured viewports, the markup stays a grid in all others.
 */
export default class ZenViewportSliderPlugin extends BaseSliderPlugin {

    /**
     * default slider options
     *
     * @type {*}
     */
    static options = deepmerge(BaseSliderPlugin.options, {
        /**
         * string of allowed viewports
         * array would be merged, but default value should be overwritten
         */
        viewports: '["XS", "SM"]',
    });

    init() {
        const opts = this.options;

        this._slider = false;
        opts.slider = SliderSettingsHelper.prepareBreakpointPxValues(opts.slider);

        // convert the string to array
        this._allowedViewports = Array.isArray(opts.viewports) ? opts.viewports : JSON.parse(opts.viewports || "[]");
        this._onViewportHasChanged = this._onViewportHasChanged.bind(this)

        this._onViewportHasChanged();
        this._registerEvents();
    }

    /**
     * Registers the necessary main event
     *
     * @private
     */
    _registerEvents() {
        document.removeEventListener("Viewport/hasChanged", this._onViewportHasChanged);
        document.addEventListener("Viewport/hasChanged", this._onViewportHasChanged);
    }

    /**
     * Detects if viewport has changed and executes
     * all necessary methods
     *
     * @private
     */
    _onViewportHasChanged() {
        if (this._isInAllowedViewports(this._allowedViewports)) {
            if (!this._slider) {
                this._initSlider();
            } else {
                super.rebuild(ViewportDetection.getCurrentViewport());
            }
        } else {
            if (this._slider) {
                this._destroySlider();
            }
        }
    }

    /**
     * Initializes the slider using the parent method
     *
     * @private
     */
    _initSlider() {
        super._getSettings(ViewportDetection.getCurrentViewport().toLowerCase());

        this.el.classList.add(this.options.initializedCls);

        const container = this.el.querySelector(this.options.containerSelector);
        const controlsContainer = this.el.querySelector(this.options.controlsSelector);
        const onInit = (sliderInfo) => {
            window.PluginManager.initializePlugins();

            this.$emitter.publish('initSlider');

            this._initAccessibilityTweaks(sliderInfo, this.el);
        };

        if (container) {
            if (this._sliderSettings.enabled) {
                container.style.display = '';
                this._slider = tns({
                    container,
                    controlsContainer,
                    onInit,
                    ...this._sliderSettings,
                });
            } else {
                container.style.display = 'none';
            }
        }

        this.$emitter.publish('afterInitSlider');
    }

    /**
     * Initializes some accessibility improvements for the tiny-slider package.
     *
     * @param {Object} sliderInfo
     * @param {HTMLElement} wrapperEl
     * @private
     */
    _initAccessibilityTweaks(sliderInfo, wrapperEl) {
        super._initAccessibilityTweaks(sliderInfo, wrapperEl);
    }

    /**
     * Destroys the slider using the parent method
     *
     * @private
     */
    _destroySlider() {
        super.destroy();
        this._slider = false;
    }

    /**
     * Checks if the current viewport is in the allowed viewports
     * @param {string[]} allowedViewports - Array of allowed viewport names
     * @returns {boolean}
     * @private
     */
    _isInAllowedViewports(allowedViewports) {
        return allowedViewports.includes(ViewportDetection.getCurrentViewport());
    }
}
