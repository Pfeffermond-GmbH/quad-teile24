/**
 * Compares two images with a draggable control. The after image is clipped via the css custom
 * property `--zen-cms-before-after-position`, so the plugin only has to keep that value in sync
 * with mouse, touch or keyboard input.
 */
export default class ZenBeforeAfterPlugin extends window.PluginBaseClass {

    static options = {

        /**
         * control selector, acts as keyboard accessible slider
         */
        control: '.cms-before-after-control',

        /**
         * class that is set on the element while the control is dragged
         */
        draggingClass: 'is-dragging',

        /**
         * css custom property that holds the current position
         */
        positionProperty: '--zen-cms-before-after-position',

        /**
         * initial position of the control in percent
         */
        startingPoint: 50,

        /**
         * the control follows the mouse without clicking
         */
        hoverStart: false,

        /**
         * the control eases towards the pointer instead of following it directly
         */
        smoothing: false,

        /**
         * time constant of the smoothing in milliseconds, the higher the slower
         */
        smoothingAmount: 100,

        /**
         * step in percent for the arrow keys
         */
        keyboardStep: 2,

        /**
         * step in percent for page up and page down
         */
        keyboardPageStep: 10,
    };

    init() {
        this._control = this.el.querySelector(this.options.control);

        if (!this._control) return;

        this._isDragging = false;
        this._isPendingTap = false;
        this._animationFrame = null;
        this._lastTimestamp = null;

        this._position = this._clamp(parseFloat(this.options.startingPoint));
        this._target = this._position;

        this._onPointerDown = this._onPointerDown.bind(this);
        this._onPointerMove = this._onPointerMove.bind(this);
        this._onPointerUp = this._onPointerUp.bind(this);
        this._onPointerCancel = this._onPointerCancel.bind(this);
        this._onHoverMove = this._onHoverMove.bind(this);
        this._onKeyDown = this._onKeyDown.bind(this);
        this._animate = this._animate.bind(this);

        this._registerEvents();
        this._render();
    }

    _registerEvents() {
        this.el.addEventListener('pointerdown', this._onPointerDown);
        this.el.addEventListener('pointermove', this._onPointerMove);
        this.el.addEventListener('pointerup', this._onPointerUp);
        this.el.addEventListener('pointercancel', this._onPointerCancel);
        this.el.addEventListener('lostpointercapture', this._onPointerCancel);
        this._control.addEventListener('keydown', this._onKeyDown);

        if (this.options.hoverStart) {
            this.el.addEventListener('pointermove', this._onHoverMove);
        }
    }

    _onPointerDown(event) {
        const isMouse = event.pointerType === 'mouse';
        const isOnControl = this._control.contains(event.target);

        if (isMouse && event.button !== 0) return;

        // the control already follows the mouse, a click would not change anything
        if (isMouse && this.options.hoverStart) return;

        this._isDragging = true;

        // a touch on the image may still turn into a page scroll, so the position is only changed
        // once the pointer moves horizontally or the touch ends as a tap
        this._isPendingTap = !isMouse && !isOnControl;

        this.el.setPointerCapture(event.pointerId);
        this.el.classList.add(this.options.draggingClass);

        // prevents text selection and the native image drag, without moving the focus to the control,
        // which would show the focus ring while dragging with the mouse
        if (isMouse) {
            event.preventDefault();
        }

        if (!this._isPendingTap) {
            this._setTarget(this._getPositionFromEvent(event));
        }
    }

    _onPointerMove(event) {
        if (!this._isDragging) return;

        this._isPendingTap = false;
        this._setTarget(this._getPositionFromEvent(event));
    }

    _onPointerUp(event) {
        if (!this._isDragging) return;

        if (this._isPendingTap) {
            this._setTarget(this._getPositionFromEvent(event));
        }

        this._endDrag(event);
    }

    _onPointerCancel(event) {
        if (!this._isDragging) return;

        this._endDrag(event);
    }

    _endDrag(event) {
        this._isDragging = false;
        this._isPendingTap = false;

        this.el.classList.remove(this.options.draggingClass);

        if (this.el.hasPointerCapture(event.pointerId)) {
            this.el.releasePointerCapture(event.pointerId);
        }
    }

    _onHoverMove(event) {
        if (event.pointerType !== 'mouse' || this._isDragging) return;

        this._setTarget(this._getPositionFromEvent(event));
    }

    _onKeyDown(event) {
        const { keyboardStep, keyboardPageStep } = this.options;
        const increaseKeys = ['ArrowRight', 'ArrowUp'];
        const decreaseKeys = ['ArrowLeft', 'ArrowDown'];

        let position = null;

        if (increaseKeys.includes(event.key)) {
            position = this._target + keyboardStep;
        } else if (decreaseKeys.includes(event.key)) {
            position = this._target - keyboardStep;
        } else if (event.key === 'PageUp') {
            position = this._target + keyboardPageStep;
        } else if (event.key === 'PageDown') {
            position = this._target - keyboardPageStep;
        } else if (event.key === 'Home') {
            position = 0;
        } else if (event.key === 'End') {
            position = 100;
        }

        if (position === null) return;

        event.preventDefault();
        this._setTarget(position, true);
    }

    _getPositionFromEvent(event) {
        const rect = this.el.getBoundingClientRect();

        return rect.width ? ((event.clientX - rect.left) / rect.width) * 100 : this._target;
    }

    _setTarget(position, immediate = false) {
        this._target = this._clamp(position);

        if (immediate || !this._useSmoothing()) {
            this._stopAnimation();
            this._position = this._target;
            this._render();

            return;
        }

        if (this._animationFrame === null) {
            this._lastTimestamp = null;
            this._animationFrame = window.requestAnimationFrame(this._animate);
        }
    }

    _animate(timestamp) {
        const elapsed = this._lastTimestamp === null ? 16 : timestamp - this._lastTimestamp;
        const factor = 1 - Math.exp(-elapsed / this.options.smoothingAmount);

        this._lastTimestamp = timestamp;
        this._position += (this._target - this._position) * factor;

        if (Math.abs(this._target - this._position) < 0.05) {
            this._position = this._target;
            this._animationFrame = null;
        } else {
            this._animationFrame = window.requestAnimationFrame(this._animate);
        }

        this._render();
    }

    _stopAnimation() {
        if (this._animationFrame === null) return;

        window.cancelAnimationFrame(this._animationFrame);
        this._animationFrame = null;
    }

    _useSmoothing() {
        if (!this.options.smoothing || parseInt(this.options.smoothingAmount, 10) <= 0) {
            return false;
        }

        return !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    _render() {
        const rounded = Math.round(this._position);

        this.el.style.setProperty(this.options.positionProperty, `${this._position}%`);

        this._control.setAttribute('aria-valuenow', String(rounded));
        this._control.setAttribute('aria-valuetext', `${rounded}%`);

        this.$emitter.publish('onPositionChange', { position: this._position });
    }

    _clamp(value) {
        if (Number.isNaN(value)) {
            return 50;
        }

        return Math.min(100, Math.max(0, value));
    }
}
