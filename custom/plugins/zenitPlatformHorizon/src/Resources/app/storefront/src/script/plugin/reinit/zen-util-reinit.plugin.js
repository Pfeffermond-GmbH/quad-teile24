import NativeEventEmitter from 'src/helper/emitter.helper';
import BootstrapUtil from 'src/utility/bootstrap/bootstrap.util';
import ThemeUtil from '../../utility/zen-theme.util';

const ON_PRODUCT_ADDED_EVENT = 'Wishlist/onProductAdded';
const ON_PRODUCT_REMOVED_EVENT = 'Wishlist/onProductRemoved';

export default class ZenUtilReInitPlugin extends window.PluginBaseClass {

    static options = {
        eventName: '',
    };

    init() {
        this._addEventListener(
            this.options.eventName,
            this._reInitialise,
            this.el
        );
    }

    /**
     * _reInitialise is responsible for initialising the plugin again,
     * when for example the listing was reloaded or the sorting changed.
     *
     * @returns {void}
     */
    _reInitialise() {
        BootstrapUtil.initBootstrapPlugins();
        ThemeUtil.initUtils();

        if (this.options.eventName === ON_PRODUCT_ADDED_EVENT || this.options.eventName === ON_PRODUCT_REMOVED_EVENT ) {
            ThemeUtil.updateWishlistTooltip();
        }
    }

    /**
     * _addEventListener is a helper method which adds a new event listener to an element,
     * ensuring that the listener won't be registered multiple times, and that an event emitter
     * is present on the element, which helps with event handling.
     *
     * @param {string} eventName
     * @param {function} callback
     * @param {HTMLElement|EventTarget} element
     *
     * @returns {void}
     */
    _addEventListener(eventName, callback, element) {
        if (!element) {
            return;
        }

        const cb = callback.bind(this);

        if (!element.$emitter) {
            element.$emitter = new NativeEventEmitter(element);
        }

        if (this._listenerPresent(element, eventName, cb)) {
            return;
        }

        element.$emitter.subscribe(eventName + '.ZenUtilReInitPlugin', cb);
    }

    /**
     * Checks if a listener for the given event is already present on the given element's $emitter.
     *
     * @param {HTMLElement|EventTarget} element
     * @param {string} eventName
     * @param {function|null} callback
     *
     * @returns {boolean}
     */
    _listenerPresent(element, eventName, callback = null) {
        if (!element?.$emitter) {
            return false;
        }

        return element.$emitter.listeners.some(listener =>
            listener.splitEventName[0] === eventName &&
            (callback === null || listener.cb === callback)
        );
    }
}
