import DeviceDetection from 'src/helper/device-detection.helper';

export default class ZenCoverSwitch extends window.PluginBaseClass {

    static options = {
        /**
         * optional parent trigger element
         */
        parentTrigger: '.product-box',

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

        this._trigger.addEventListener(overEvent, this._onMouseOver.bind(this));
    }

    _onMouseOver() {
        if (this.el.src) return;

        if (this.el.dataset.src) {
            this.el.src = this.el.dataset.src;
        }

        if (this.el.dataset.srcset) {
            this.el.srcset = this.el.dataset.srcset;
        }

        this.el.removeAttribute('data-src');
        this.el.removeAttribute('data-srcset');
    }
}
