import OffCanvas from 'src/plugin/offcanvas/offcanvas.plugin';

export default class ZenOffCanvasTopBarPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * initial content of the
         * offcanvas element
         */
        initialContentSelector: '.js-top-bar-offcanvas-initial-content',

        /**
         * from which direction the
         * offcanvas opens
         */
        offcanvasPostion: 'right',

        /**
         * additional class for the offcanvas
         */
        additionalClass: 'top-bar-offcanvas',


        cookieConfigurationSelector: '[data-cookie-permission]'
    };

    init() {
        this._registerEvents();
    }

    /**
     * Register events to handle opening the Detail TopBar OffCanvas
     * by clicking a defined trigger selector
     * @private
     */
    _registerEvents() {
        this.el.addEventListener('click', this._onClickOffCanvasTopBar.bind(this));
    }

    /**
     * On clicking the trigger item the OffCanvas shall open and the current
     * topBar content may be fetched and shown inside the OffCanvas.
     * @param {Event} event
     * @private
     */
    _onClickOffCanvasTopBar(event) {
        event.preventDefault();
        const initialContentElement = document.querySelector(this.options.initialContentSelector);

        if (!initialContentElement) {
            return;
        }

        this._content = initialContentElement.innerHTML;

        if (this._content.length > 0) {
            try {
                OffCanvas.open(
                    this._content,
                    () => {
                        window.PluginManager.initializePlugins();
                        this._initializeCookieConfiguration();
                    },
                    this.options.offcanvasPostion,
                    true,
                    OffCanvas.REMOVE_OFF_CANVAS_DELAY(),
                    false
                );
                OffCanvas.setAdditionalClassName(this.options.additionalClass);
            } catch (error) {
                console.error('Error opening offcanvas:', error);
            }
        }

        this.$emitter.publish('onClickOffCanvasTopBar');
    }

    /**
     * ... triggers the _registerEvents method of the CookieConfiguration Plugin
     * this is needed to reinitialize the event listeners for /cookie/offcanvas
     * links
     *
     * @private
     */
    _initializeCookieConfiguration() {
        const opts = this.options;

        // ... get plugin instance
        const cookieConfiguration = document.querySelector(opts.cookieConfigurationSelector);

        if (cookieConfiguration) {
            this._cookieConfigurationPlugin = window.PluginManager.getPluginInstanceFromElement(cookieConfiguration, 'CookieConfiguration');
        }

        if (this._cookieConfigurationPlugin) {
            this._cookieConfigurationPlugin._registerEvents();
        }
    }
}
