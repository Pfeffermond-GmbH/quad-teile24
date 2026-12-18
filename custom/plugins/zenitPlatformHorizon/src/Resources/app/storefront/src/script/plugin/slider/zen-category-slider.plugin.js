import deepmerge from 'deepmerge';
import { tns } from 'tiny-slider';
import ViewportDetection from 'src/helper/viewport-detection.helper';
import BaseSliderPlugin from 'src/plugin/slider/base-slider.plugin';
import SliderSettingsHelper from 'src/plugin/slider/helper/slider-settings.helper';

export default class ZenCategorySliderPlugin extends BaseSliderPlugin {

    /**
     * default slider options
     *
     * @type {*}
     */
    static options = deepmerge(BaseSliderPlugin.options, {
        containerSelector: '[data-category-listing-slider-container=true]',
        controlsSelector: '[data-category-listing-slider-controls=true]',
        /**
         * string of allowed viewports
         * array would be merged, but default value should be overwritten
         */
        viewports: '["XS", "SM"]',
    });

    init() {
        this._slider = false;
        this.options.slider = SliderSettingsHelper.prepareBreakpointPxValues(this.options.slider);
        this._onViewportHasChanged = this._onViewportHasChanged.bind(this)

        this._getSettings(ViewportDetection.getCurrentViewport());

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
        const opts = this.options;

        if (this._isInAllowedViewports(opts.viewports)) {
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
