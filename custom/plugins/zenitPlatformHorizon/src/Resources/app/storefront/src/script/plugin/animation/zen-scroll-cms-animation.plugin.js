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

        this._baseSliderPlugins = [...document.querySelectorAll(this.options.baseSliderSelector)]
            .map((slider) => window.PluginManager.getPluginInstanceFromElement(slider, 'BaseSlider'))
            .filter(Boolean);

        this._addAttributes();
        this._registerEvents();
    }

    _registerEvents() {
        document.addEventListener("Viewport/hasChanged", this._addAttributes.bind(this));

        // AOS only measures the positions on init, so layout changes until the page is loaded need a refresh
        if (document.readyState !== 'complete') {
            window.addEventListener('load', this._refreshAOS.bind(this), { once: true });
        }

        // subscribe to the initSlider event of all base sliders
        // in case of vertical sliders, the AOS has to be refreshed after the slider is initialized
        this._baseSliderPlugins.forEach((baseSliderPlugin) => {
            baseSliderPlugin.$emitter.subscribe('initSlider.ZenScrollCmsAnimationPlugin', this._refreshAOS.bind(this));
        });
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
            // early return if the element already has the data-aos attribute
            if (element.hasAttribute('data-aos')) return;

            // Set CSS custom properties for duration & delay
            element.style.setProperty('--aos-duration', `${this.options.animationDuration}ms`);
            element.style.setProperty('--aos-delay', `${this.options.animationDelay}ms`);

            const animationType = animationTypes.find((animation) =>
                element.classList.contains(animation)
            );

            if (animationType) {
                element.classList.remove(animationType);
                element.setAttribute('data-aos', `zen-${animationType}`);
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