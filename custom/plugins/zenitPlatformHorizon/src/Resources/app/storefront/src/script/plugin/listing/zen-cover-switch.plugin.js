export default class ZenCoverSwitch extends window.PluginBaseClass {

    static options = {

        /**
         * second | scrub | arrows
         */
        mode: 'second',

        /**
         * switch-instant | switch-crossfade | switch | switch-fade | switch-slide | switch-flip
         */
        transition: 'switch',

        /**
         * plays the videos while they are shown, like the core option "autoplay videos in listing"
         */
        autoplayVideos: false,

        cardSelector: '.product-box',
        wrapperSelector: '.product-image-wrapper',
        mediaSelector: '.zen-cover-switch-media',
        templateSelector: '.zen-cover-switch-template',
        imageSelector: '.zen-cover-switch-image',
        indicatorItemSelector: '.zen-cover-switch-indicator-item',
        prevSelector: '[data-zen-cover-switch-prev]',
        nextSelector: '[data-zen-cover-switch-next]',

        activeClass: 'is-active',
        leavingClass: 'is-leaving',
        beforeClass: 'is-before',

        /**
         * set on the image wrapper, hides the cover
         */
        switchedClass: 'zen-cover-switch-is-switched',

        /**
         * set on the image wrapper, delays hiding the cover until the next image is visible
         */
        animatedClass: 'zen-cover-switch-is-animated',

        /**
         * set on the image wrapper, slides the cover out with the images
         */
        slideClass: 'zen-cover-switch-is-slide',
    };

    init() {
        const opts = this.options;

        this._card = this.el.closest(opts.cardSelector);
        this._wrapper = this.el.closest(opts.wrapperSelector);
        this._media = this.el.querySelector(opts.mediaSelector);

        const template = this.el.querySelector(opts.templateSelector);

        if (!this._card || !this._wrapper || !this._media || !template) {
            return;
        }

        // the images stay in the inert template content until they are needed
        this._images = Array.from(template.content.querySelectorAll(opts.imageSelector));
        this._indicatorItems = Array.from(this.el.querySelectorAll(opts.indicatorItemSelector));
        this._count = this._images.length + 1;
        this._index = 0;
        this._visibleIndex = 0;
        this._pointer = null;
        this._frame = null;
        this._isAnimated = opts.transition !== 'switch-instant' && !window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (this._isAnimated) {
            this._wrapper.classList.add(opts.animatedClass);
            this._wrapper.classList.toggle(opts.slideClass, opts.transition === 'switch-slide');
        }

        this._registerEvents();
    }

    _registerEvents() {
        this._card.addEventListener('pointerenter', this._onPointerEnter.bind(this));
        this._card.addEventListener('pointerleave', this._onPointerLeave.bind(this));
        this._media.addEventListener('transitionend', this._onTransitionEnd.bind(this));

        // the arrows also exist in the mouse position mode, as fallback on touch devices
        this.el.querySelector(this.options.prevSelector)?.addEventListener('click', this._onPrevClick.bind(this));
        this.el.querySelector(this.options.nextSelector)?.addEventListener('click', this._onNextClick.bind(this));

        if (this.options.mode === 'arrows') return;

        // the stretched link of the product name covers the image, so the pointer position is checked on the card
        this._card.addEventListener('pointermove', this._onPointerMove.bind(this));
    }

    /**
     * Touch and pen input is ignored, so the first tap always opens the product.
     *
     * @param {PointerEvent} event
     * @returns {boolean}
     */
    _isMouse(event) {
        return event.pointerType === 'mouse';
    }

    _onPointerEnter(event) {
        if (!this._isMouse(event)) return;

        this._loadImage(1);
    }

    _onPointerMove(event) {
        if (!this._isMouse(event)) return;

        this._pointer = { x: event.clientX, y: event.clientY };

        if (this._frame) return;

        this._frame = window.requestAnimationFrame(() => {
            this._frame = null;
            this._updateFromPointer();
        });
    }

    _onPointerLeave(event) {
        if (!this._isMouse(event)) return;

        if (this._frame) {
            window.cancelAnimationFrame(this._frame);
            this._frame = null;
        }

        if (this.options.mode !== 'arrows') {
            this._show(0);
        }
    }

    _onPrevClick() {
        this._show((this._index - 1 + this._count) % this._count);
    }

    _onNextClick() {
        this._show((this._index + 1) % this._count);
    }

    /**
     * Removes the leaving state once the incoming image is fully visible,
     * so a smaller image (display mode "standard") doesn't reveal the previous one,
     * or once the previous image has slid out on the way back to the cover.
     *
     * @param {TransitionEvent} event
     */
    _onTransitionEnd(event) {
        const { classList } = event.target;
        const isLeft = this._visibleIndex === 0 && classList.contains(this.options.leavingClass);

        if (!classList.contains(this.options.activeClass) && !isLeft) return;

        this._images.forEach(image => image.classList.remove(this.options.leavingClass));
    }

    _updateFromPointer() {
        const { x, y } = this._pointer;
        const rect = this._wrapper.getBoundingClientRect();
        const isInside = x >= rect.left && x <= rect.right && y >= rect.top && y <= rect.bottom;

        if (!isInside) {
            this._show(0);
            return;
        }

        if (this.options.mode === 'second') {
            this._show(1);
            return;
        }

        const index = Math.floor((x - rect.left) / rect.width * this._count);

        this._show(Math.min(this._count - 1, Math.max(0, index)));
    }

    /**
     * Shows the image with the given index, 0 being the cover.
     * An image that isn't loaded yet is shown as soon as it is loaded,
     * a video right away, as it shows its poster or loads nothing before playing on some devices.
     *
     * @param {number} index
     */
    _show(index) {
        if (index === this._index) return;

        this._index = index;
        this._loadImage(index);
        this._loadImage(index + 1);

        const image = this._images[index - 1];

        if (image && !this._isVideo(image) && !image.complete) {
            image.addEventListener('load', () => {
                if (this._index === index) {
                    this._render(index);
                }
            }, { once: true });

            return;
        }

        this._render(index);
    }

    /**
     * @param {number} index
     */
    _render(index) {
        const opts = this.options;
        const previousIndex = this._visibleIndex;

        if (index === previousIndex) return;

        this._visibleIndex = index;

        this._images.forEach((image, i) => {
            const imageIndex = i + 1;

            image.classList.toggle(opts.activeClass, imageIndex === index);
            // the cover lies below the images, so the previous image has to fade out on the way back, but slides out with the slide transition
            image.classList.toggle(opts.leavingClass, this._isAnimated && (index > 0 || opts.transition === 'switch-slide') && imageIndex === previousIndex);
            image.classList.toggle(opts.beforeClass, imageIndex < index);

            if (this._isVideo(image)) {
                this._toggleVideo(image, imageIndex === index);
            }
        });

        this._indicatorItems.forEach((item, i) => {
            item.classList.toggle(opts.activeClass, i === index);
        });

        this._wrapper.classList.toggle(opts.switchedClass, index > 0);
    }

    /**
     * @param {HTMLElement} image
     * @returns {boolean}
     */
    _isVideo(image) {
        return image.localName === 'video';
    }

    /**
     * @param {HTMLVideoElement} video
     * @param {boolean} isActive
     */
    _toggleVideo(video, isActive) {
        if (!isActive) {
            video.pause();
            return;
        }

        if (this.options.autoplayVideos) {
            // playback may be blocked by the browser, the video then shows its first frame
            video.play().catch(() => {});
        }
    }

    /**
     * Inserts the image with the given index into the DOM, which starts loading it.
     *
     * @param {number} index
     */
    _loadImage(index) {
        const image = this._images[index - 1];

        if (!image || image.isConnected) return;

        this._media.appendChild(image);

        // applies the initial position before the image becomes active, so the transition runs
        void image.offsetWidth;
    }
}
