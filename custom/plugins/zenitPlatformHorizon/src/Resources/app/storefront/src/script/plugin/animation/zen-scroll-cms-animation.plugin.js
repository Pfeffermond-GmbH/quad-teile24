import AOS from '../../vendor/aos';

export default class ZenScrollCmsAnimationPlugin extends window.PluginBaseClass {

    static options = {
        animationClass: '.zen-animate',
        animationDuration: 1000,
        animationDelay: 250,
        offset: 0,
        baseSliderSelector: '[data-base-slider]'
    };

    init() {
        const opts = this.options;

        this._elements = document.querySelectorAll(opts.animationClass);
        if (!this._elements || !this._elements.length) return;

        const slider = document.querySelector(this.options.baseSliderSelector);
        if (slider) {
            this._baseSliderPlugin = window.PluginManager.getPluginInstanceFromElement(slider, 'BaseSlider');
        }

        this._addAttributes();
        this._registerEvents();
    }

    _registerEvents() {
        document.addEventListener("Viewport/hasChanged", this._addAttributes.bind(this));

        // if there is a base slider plugin, subscribe to the initSlider event
        // in case of vertical sliders, the AOS has to be refreshed after the slider is initialized
        if (this._baseSliderPlugin) {
            this._baseSliderPlugin.$emitter.subscribe('initSlider', this._refreshAOS.bind(this));
        }
    }

    _addAttributes() {
        const animationTypes = [
            'fade-in', 'fade-in-top', 'fade-in-bottom', 'fade-in-fwd',
            'slide-in-top', 'slide-in-right', 'slide-in-bottom', 'slide-in-left',
            'slide-in-blurred-top', 'slide-in-bck-center', 'slide-in-blurred-bottom',
            'puff-in-center', 'flip-in-hor-top', 'flip-in-hor-bottom',
            'swing-in-bottom-fwd', 'bounce-in-bottom', 'scale-in-center', 'image-scale-in'
        ];

        this._elements.forEach((element) => {
            // Set CSS custom properties for duration & delay
            element.style.setProperty('--aos-duration', `${this.options.animationDuration}ms`);
            element.style.setProperty('--aos-delay', `${this.options.animationDelay}ms`);

            const animationType = animationTypes.find((animation) =>
                element.classList.contains(animation)
            );

            if (animationType) {
                element.classList.remove(animationType);
                element.setAttribute('data-aos', animationType);
            }
        });

        this._initAOS();
    }

    _initAOS() {
        AOS.init({
            offset: this.options.offset,
            once: true
        });
    }

    _refreshAOS() {
        AOS.refresh();
    }
}