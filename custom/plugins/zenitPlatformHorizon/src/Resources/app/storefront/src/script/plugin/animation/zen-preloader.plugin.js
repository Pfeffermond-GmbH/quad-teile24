import DeviceDetection from 'src/helper/device-detection.helper';

export default class ZenPreloaderPlugin extends window.PluginBaseClass {

    static options = {

        animationIn: 'fade-in-fwd',
        /**
         * animation out class
         */
        animationOut: 'fade-out',

        /**
         * Download Links
         *
         * @type {String}
         */
        downloadSelector: 'a[download]',

        /**
         * Mailto Links
         *
         * @type {String}
         */
        mailtoSelector: 'a[href^=mailto]',

        /**
         * Tel Links
         *
         * @type {String}
         */
        telSelector: 'a[href^=tel]',

        /**
         * time in ms for setTimeout
         *
         * @type {number}
         */
        timeout: 300,

        /**
         * max time in ms for setTimeout
         *
         *
         * @type {number}
         */
        maxTimeout: 10000
    };

    init() {
        const opts = this.options;

        this._downloadTriggers = document.querySelectorAll(opts.downloadSelector);
        this._telTriggers = document.querySelectorAll(opts.telSelector);
        this._mailtoTriggers = document.querySelectorAll(opts.mailtoSelector);
        this.ignoreOnbeforeunload = false;

        this._registerEvents();
    }

    _registerEvents() {
        const clickEvent = 'click';
        const loadEvent = (DeviceDetection.isIOSDevice()) ? 'pageshow' : 'load';
        const hideEvent = (DeviceDetection.isIOSDevice()) ? 'pagehide' : 'visibilitychange';

        if (document.readyState === 'complete') {
            this._hidePreloader(this.options.timeout);
        } else {
            window.addEventListener(loadEvent, this._hidePreloader.bind(this, this.options.timeout));
        }

        // ... will not work on iOS devices
        window.addEventListener('beforeunload', this._showPreloader.bind(this));

        // ... important to hide preloader on unload because of browser history back button
        window.addEventListener(hideEvent, () => {
            if (hideEvent === 'visibilitychange' && document.visibilityState === 'hidden') {
                this._hidePreloader(this.options.timeout);
            } else if (hideEvent === 'pagehide') {
                this._hidePreloader(this.options.timeout);
            }
        });

        // In the event listener, we check the persisted property of the event object. If it's true,
        // it means the page is being shown from the bfcache (e.g., when the back button is used),
        // and you can execute the code to hide the div layer.
        window.addEventListener('pageshow', (event) => {
            var persisted = event.persisted;

            if (persisted) {
                this._hidePreloader(this, this.options.timeout);
            }
        });

        if (this._downloadTriggers) {
            this._downloadTriggers.forEach(downloadTrigger => {
                downloadTrigger.addEventListener(clickEvent, () => {
                    this.ignoreOnbeforeunload = true;
                });
            })
        }

        if (this._telTriggers) {
            this._telTriggers.forEach(telTrigger => {
                telTrigger.addEventListener(clickEvent, () => {
                    this.ignoreOnbeforeunload = true;
                });
            })
        }

        if (this._mailtoTriggers) {
            this._mailtoTriggers.forEach(mailtoTrigger => {
                mailtoTrigger.addEventListener(clickEvent, () => {
                    this.ignoreOnbeforeunload = true;
                });
            })
        }
    }

    _hidePreloader(timeout) {
        setTimeout(() => {
            this.el.classList.add('js-' + this.options.animationOut);
            this.el.classList.remove('js-' + this.options.animationIn);
        }, timeout)
    }

    _showPreloader() {
        if (!this.ignoreOnbeforeunload) {
            this.el.classList.remove('js-' + this.options.animationOut);
            this.el.classList.add('js-' + this.options.animationIn);
        }

        this.ignoreOnbeforeunload = false;

        // force hides the preloader if we get stuck in beforeunload event, for example
        this._hidePreloader(this.options.maxTimeout);
    }
}
