export default class ZenParallaxMousemovePlugin extends window.PluginBaseClass {

    static options = {

        /**
         * parallax speed
         */
        speed: '5',

        /**
         * parallaxTargetSelector
         */
        parallaxTargetSelector: '',

        /**
         * debounce time
         */
        moveDebounceTime: 10,

        /**
         * duration for the first move in ms
         */
        firstMoveDuration: 300
    };

    init() {
        this._parallaxTarget = this.el.querySelectorAll(this.options.parallaxTargetSelector);
        if (!this._parallaxTarget || !this._parallaxTarget.length) return;

        this._didFirstMove = false;
        this._registerEvents();
    }

    _registerEvents() {
        this.el.addEventListener('mousemove', this._onMouseMove.bind(this));
        this.el.addEventListener('mouseleave', () => { this._didFirstMove = false; });
        this.el.addEventListener('mouseenter', () => { this._didFirstMove = false; });
    }

    _onMouseMove(event) {
        const apply = (withTransition = false) => {
            this._parallaxTarget.forEach(item => {
                const position = item.getAttribute('data-zen-speed') ? item.getAttribute('data-zen-speed') : this.options.speed;

                const x = (window.innerWidth - event.pageX * position) / 90;
                const y = (window.innerHeight - event.pageY * position) / 90;

                if (withTransition) {
                    item.style.transition = `transform ${this.options.firstMoveDuration}ms ease-out`;
                }

                item.style.transform = `translateX(${x}px) translateY(${y}px)`;
            });

            if (withTransition) {
                setTimeout(() => {
                    this._parallaxTarget.forEach(item => {
                        item.style.transition = '';
                    });
                }, this.options.firstMoveDuration + 20);
            }
        };

        if (!this._didFirstMove) {
            this._didFirstMove = true;
            apply(true);
            return;
        }

        apply(false);
    }
}