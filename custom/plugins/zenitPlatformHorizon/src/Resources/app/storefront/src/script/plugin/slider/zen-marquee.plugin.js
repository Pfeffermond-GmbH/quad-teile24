import Debouncer from 'src/helper/debouncer.helper';

/**
 * Fills a marquee band with as many copies of the item group as the viewport needs and
 * derives the animation distance and duration from the measured group width. That keeps
 * the configured speed constant in px/s, no matter how many or how long the texts are.
 */
export default class ZenMarqueePlugin extends window.PluginBaseClass {

    static options = {

        /**
         * track selector, holds all item groups
         */
        track: '.cms-marquee-track',

        /**
         * item group selector, one group holds the configured items once
         */
        group: '.cms-marquee-group',

        /**
         * attribute that marks a group as a generated copy
         */
        cloneAttribute: 'data-zen-marquee-clone',

        /**
         * scroll speed in pixel per second
         */
        speed: 30,

        /**
         * minimum amount of groups, needed for a seamless loop
         */
        minGroups: 2,

        /**
         * upper limit, prevents an unreasonable amount of nodes with very short texts
         */
        maxGroups: 40,

        /**
         * debounce time of the rebuild on viewport changes
         */
        resizeDebounceTime: 100,
    };

    init() {
        const opts = this.options;

        this._track = this.el.querySelector(opts.track);

        if (!this._track) return;

        this._template = this._track.querySelector(`${opts.group}:not([${opts.cloneAttribute}])`);

        if (!this._template) return;

        this._debouncedBuild = Debouncer.debounce(this._build.bind(this), opts.resizeDebounceTime);

        this._registerEvents();
        this._build();
    }

    _registerEvents() {
        // web fonts change the group width, so the marquee has to be rebuilt once they are ready
        document.fonts.ready.then(() => this._build());

        window.addEventListener('resize', this._debouncedBuild);
        window.addEventListener('orientationchange', this._debouncedBuild);
    }

    _build() {
        const groupWidth = this._template.getBoundingClientRect().width;

        if (!groupWidth) return;

        // never trust the rendered band width alone: capping it at the viewport keeps the
        // amount of clones from feeding back into the width it was calculated from
        const available = Math.min(
            this.el.getBoundingClientRect().width || window.innerWidth,
            window.innerWidth
        );
        const groups = Math.min(
            this.options.maxGroups,
            Math.max(this.options.minGroups, Math.ceil((available * 2) / groupWidth))
        );

        this._buildGroups(groups);

        const speed = Math.max(1, parseInt(this.options.speed, 10) || 30);

        this.el.style.setProperty('--zen-cms-marquee-shift', `${groupWidth}px`);
        this.el.style.setProperty('--zen-cms-marquee-duration', `${groupWidth / speed}s`);
    }

    _buildGroups(groups) {
        const clones = this._track.querySelectorAll(`[${this.options.cloneAttribute}]`);

        if (clones.length === groups - 1) return;

        clones.forEach(clone => clone.remove());

        const fragment = document.createDocumentFragment();

        for (let i = 1; i < groups; i++) {
            const clone = this._template.cloneNode(true);

            clone.setAttribute(this.options.cloneAttribute, 'true');
            clone.setAttribute('aria-hidden', 'true');
            clone.querySelectorAll('a').forEach(link => link.setAttribute('tabindex', '-1'));

            fragment.appendChild(clone);
        }

        this._track.appendChild(fragment);
    }
}
