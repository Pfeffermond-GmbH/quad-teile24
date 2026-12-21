import Debouncer from 'src/helper/debouncer.helper';

export default class ZenScrollbarWidthPlugin extends window.PluginBaseClass {

    static options = {
        resizeDebounceTime: 200,
    };

    init() {
        this._getScrollbarWidth();
        this._registerEvents();
    }

    /**
     * Register the window resize listener.
     * Adds click/touch listeners for the navigation buttons.
     *
     * @public
     * @method registerEvents
     */
    _registerEvents() {
        window.addEventListener(
            'resize',
            Debouncer.debounce(
                this._getScrollbarWidth.bind(this),
                this.options.resizeDebounceTime
            )
        );

        this._getSidebarScrollbarWidth();
    }

    _getScrollbarWidth() {
        const scrollbarWidth = window.innerWidth - document.documentElement.clientWidth;

        document.documentElement.style.setProperty (
            '--zen-scrollbar-width',
            `${scrollbarWidth}px`
        );
    }

    _getSidebarScrollbarWidth() {
        const div = document.createElement('div');
        div.style.width = '100px';
        div.style.height = '100px';
        div.style.overflow = 'scroll';
        div.style.position = 'absolute';
        div.style.scrollbarWidth = 'thin';
        div.style.top = '-9999px';
        div.style.visibility = 'hidden';
        document.body.appendChild(div);
        const scrollbarWidth = div.offsetWidth - div.clientWidth;

        document.documentElement.style.setProperty(
            '--zen-scrollbar-thin-width',
            `${scrollbarWidth}px`
        );

        document.body.removeChild(div);
    }
}
