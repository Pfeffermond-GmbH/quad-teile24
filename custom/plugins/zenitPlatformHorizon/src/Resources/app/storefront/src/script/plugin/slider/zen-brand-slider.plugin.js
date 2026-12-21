import deepmerge from 'deepmerge';
import ZenViewportSliderPlugin from './zen-viewport-slider.plugin';

export default class ZenBrandSliderPlugin extends ZenViewportSliderPlugin {

    /**
     * default slider options
     *
     * @type {*}
     */
    static options = deepmerge(ZenViewportSliderPlugin.options, {
        containerSelector: '[data-zen-brand-slider-container=true]',
        controlsSelector: '[data-zen-brand-slider-controls=true]',
    });
}
