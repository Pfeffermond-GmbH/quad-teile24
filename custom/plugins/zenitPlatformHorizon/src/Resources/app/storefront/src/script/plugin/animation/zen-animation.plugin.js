import DeviceDetection from 'src/helper/device-detection.helper';

export default class ZenAnimationPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * animation-in class
         */
        animationIn: 'animation-in',

        /**
         * animation-out class
         */
        animationOut: 'animation-out',

        /**
         * optional parent trigger element
         */
        parentTrigger: '',
    };

    init() {
        const opts = this.options;

        this._trigger = opts.parentTrigger
            ? this.el.closest(opts.parentTrigger)
            : this.el.parentNode;

        this._registerEvents();
    }

    _registerEvents() {
        const overEvent = (DeviceDetection.isTouchDevice()) ? 'touchmove' : 'mouseover';
        const outEvent = (DeviceDetection.isTouchDevice()) ? 'touchend' : 'mouseout';

        this._trigger.addEventListener(overEvent, this._onMouseOver.bind(this));
        this._trigger.addEventListener(outEvent, this._onMouseOut.bind(this));
    }

    _onMouseOver() {
        this._trigger.classList.remove('js-' + this.options.animationOut);
        this._trigger.classList.add('js-' + this.options.animationIn);
    }

    _onMouseOut() {
        this._trigger.classList.remove('js-' + this.options.animationIn);
        this._trigger.classList.add('js-' + this.options.animationOut);
    }
}
