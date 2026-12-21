import deepmerge from 'deepmerge';
import ZenViewportSliderPlugin from './zen-viewport-slider.plugin';

export default class ZenTestimonialSliderPlugin extends ZenViewportSliderPlugin {

    /**
     * default slider options
     *
     * @type {*}
     */
    static options = deepmerge(ZenViewportSliderPlugin.options, {
        containerSelector: '[data-zen-testimonial-slider-container=true]',
        controlsSelector: '[data-zen-testimonial-slider-controls=true]',
    });
}
