import deepmerge from 'deepmerge';
import ZenViewportSliderPlugin from './zen-viewport-slider.plugin';

export default class ZenCategorySliderPlugin extends ZenViewportSliderPlugin {

    /**
     * default slider options
     *
     * @type {*}
     */
    static options = deepmerge(ZenViewportSliderPlugin.options, {
        containerSelector: '[data-category-listing-slider-container=true]',
        controlsSelector: '[data-category-listing-slider-controls=true]',
    });
}
