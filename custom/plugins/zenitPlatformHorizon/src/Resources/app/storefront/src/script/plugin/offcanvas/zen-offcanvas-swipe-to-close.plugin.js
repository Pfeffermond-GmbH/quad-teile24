import DeviceDetection from 'src/helper/device-detection.helper';

// distance in px the finger must travel before we lock onto a swipe axis
const ACTIVATION_DISTANCE = 8;

export default class ZenOffcanvasSwipeToClosePlugin extends window.PluginBaseClass {

    static options = {

        /**
         * fraction of the panel size the swipe must cover to trigger a close
         */
        threshold: 0.3,

        /**
         * flick speed in px/ms that triggers a close below the distance threshold
         */
        velocityThreshold: 0.5,

        /**
         * render a visual drag handle
         */
        showHandle: true,

        /**
         * class of the injected drag handle
         */
        handleClass: 'offcanvas-swipe-handle',

        /**
         * class set on the offcanvas while it is being dragged
         */
        draggingClass: 'is-swiping',

        /**
         * offcanvas matching this selector is skipped
         */
        excludeSelector: '[data-offcanvas-no-swipe]',
    };

    init() {
        this._onShown = this._onShown.bind(this);
        document.addEventListener('shown.bs.offcanvas', this._onShown);
    }

    /**
     * A new offcanvas became visible: add the handle, wire up the swipe
     * listeners and tear everything down again when it hides.
     *
     * @param {Event} event
     * @private
     */
    _onShown(event) {
        const offcanvas = event.target;
        const options = this.options;

        if (!DeviceDetection.isTouchDevice()) {
            return;
        }

        if (!offcanvas || (options.excludeSelector && offcanvas.matches(options.excludeSelector))) {
            return;
        }

        const direction = this._getCloseDirection(offcanvas);
        if (!direction) {
            return;
        }

        this._ensureHandle(offcanvas);

        // ... AbortController removes every listener at once when the offcanvas hides
        const controller = new AbortController();
        const { signal } = controller;
        const gesture = this._createGesture();

        offcanvas.addEventListener('touchstart', (event) => this._onTouchStart(event, gesture, direction, offcanvas), { signal, passive: true });
        offcanvas.addEventListener('touchmove', (event) => this._onTouchMove(event, gesture, direction, offcanvas), { signal, passive: false });
        offcanvas.addEventListener('touchend', (event) => this._onTouchEnd(event, gesture, direction, offcanvas), { signal });
        offcanvas.addEventListener('touchcancel', (event) => this._onTouchEnd(event, gesture, direction, offcanvas), { signal });

        offcanvas.addEventListener('hidden.bs.offcanvas', () => {
            controller.abort();
            this._resetPanel(offcanvas);
        }, { once: true });
    }

    /**
     * @returns {Object} fresh gesture state
     * @private
     */
    _createGesture() {
        return { active: false, locked: false, fromHandle: false, scroller: null, startX: 0, startY: 0, startTime: 0, delta: 0, size: 0, backdrop: null };
    }

    /**
     * @param {TouchEvent} event
     * @param {Object} gesture
     * @param {Object} direction
     * @param {HTMLElement} offcanvas
     * @private
     */
    _onTouchStart(event, gesture, direction, offcanvas) {
        // ... ignore multi-touch (pinch/zoom)
        if (event.touches.length !== 1) {
            gesture.active = false;
            return;
        }

        const touch = event.touches[0];

        gesture.active = true;
        gesture.locked = false;
        // ... the drag handle is a guaranteed drag zone (bypasses scroll coordination)
        gesture.fromHandle = !!event.target.closest(`.${this.options.handleClass}`);
        // ... nearest vertically scrollable ancestor, for nested-scroll coordination
        gesture.scroller = direction.axis === 'y' ? this._scrollableAncestor(event.target, offcanvas) : null;
        gesture.startX = touch.clientX;
        gesture.startY = touch.clientY;
        gesture.startTime = event.timeStamp;
        gesture.delta = 0;
        gesture.size = direction.axis === 'x' ? offcanvas.offsetWidth : offcanvas.offsetHeight;
    }

    /**
     * Locks onto the close axis, then drags the panel with the finger.
     *
     * @param {TouchEvent} event
     * @param {Object} gesture
     * @param {Object} direction
     * @param {HTMLElement} offcanvas
     * @private
     */
    _onTouchMove(event, gesture, direction, offcanvas) {
        if (!gesture.active) {
            return;
        }

        const touch = event.touches[0];

        if (!gesture.locked) {
            const primary = direction.axis === 'x' ? touch.clientX - gesture.startX : touch.clientY - gesture.startY;
            const cross = direction.axis === 'x' ? touch.clientY - gesture.startY : touch.clientX - gesture.startX;

            if (Math.abs(primary) < ACTIVATION_DISTANCE && Math.abs(cross) < ACTIVATION_DISTANCE) {
                return;
            }

            // ... cross-axis or opening direction → hand the gesture back to the browser (scroll)
            if (Math.abs(cross) > Math.abs(primary) || Math.sign(primary) !== direction.sign) {
                gesture.active = false;
                return;
            }

            // ... vertical panels coordinate with the content scroll (nested scrolling):
            // while the content can still scroll towards the closing edge, let it scroll and
            // re-check next move. The drag handle bypasses this as a guaranteed drag zone.
            if (direction.axis === 'y' && !gesture.fromHandle && !this._isAtClosingEdge(gesture.scroller, direction)) {
                return;
            }

            this._startDrag(gesture, offcanvas);

            // ... reset the origin to the hand-off point so the panel does not jump
            gesture.startX = touch.clientX;
            gesture.startY = touch.clientY;
            gesture.startTime = event.timeStamp;
        }

        // ... we own the gesture now → stop scrolling
        event.preventDefault();

        // ... project onto the closing direction, clamp to the panel size
        const offset = direction.axis === 'x' ? touch.clientX - gesture.startX : touch.clientY - gesture.startY;
        gesture.delta = Math.max(0, Math.min(offset * direction.sign, gesture.size));
        offcanvas.style.transform = this._transformFor(direction, gesture.delta);
        this._fadeBackdrop(gesture);
    }

    /**
     * @param {TouchEvent} event
     * @param {Object} gesture
     * @param {Object} direction
     * @param {HTMLElement} offcanvas
     * @private
     */
    _onTouchEnd(event, gesture, direction, offcanvas) {
        if (!gesture.active) {
            return;
        }
        gesture.active = false;

        if (!gesture.locked) {
            return;
        }

        offcanvas.classList.remove(this.options.draggingClass);
        offcanvas.style.transition = '';
        if (gesture.backdrop) {
            gesture.backdrop.style.opacity = '';
        }

        const velocity = gesture.delta / Math.max(1, event.timeStamp - gesture.startTime);
        const shouldClose = gesture.delta >= gesture.size * this.options.threshold
            || velocity >= this.options.velocityThreshold;

        if (shouldClose) {
            // ... move fully out, then sync Bootstrap state (backdrop, focus, cleanup)
            offcanvas.style.transform = this._transformFor(direction, gesture.size);
            this._close(offcanvas);
        } else {
            // ... snap back to the open position
            offcanvas.style.transform = '';
        }
    }

    /**
     * @param {Object} gesture
     * @param {HTMLElement} offcanvas
     * @private
     */
    _startDrag(gesture, offcanvas) {
        gesture.locked = true;
        gesture.backdrop = document.querySelector('.offcanvas-backdrop');
        offcanvas.classList.add(this.options.draggingClass);
        offcanvas.style.transition = 'none';
    }

    /**
     * Closes the offcanvas via the Bootstrap API, which triggers all
     * registered `hide.bs.offcanvas` cleanup (singleton removal, focus, ...).
     *
     * @param {HTMLElement} offcanvas
     * @private
     */
    _close(offcanvas) {
        window.bootstrap.Offcanvas.getOrCreateInstance(offcanvas).hide();
        this.$emitter.publish('swipeClose', { offcanvas });
    }

    /**
     * Fades the backdrop proportionally to the drag progress.
     *
     * @param {Object} gesture
     * @private
     */
    _fadeBackdrop(gesture) {
        if (gesture.backdrop && gesture.size > 0) {
            gesture.backdrop.style.opacity = (1 - (gesture.delta / gesture.size)).toString();
        }
    }

    /**
     * @param {Object} direction
     * @param {number} distance
     * @returns {string}
     * @private
     */
    _transformFor(direction, distance) {
        const offset = direction.sign * distance;

        return direction.axis === 'x' ? `translateX(${offset}px)` : `translateY(${offset}px)`;
    }

    /**
     * @param {HTMLElement} offcanvas
     * @private
     */
    _resetPanel(offcanvas) {
        offcanvas.classList.remove(this.options.draggingClass);
        offcanvas.style.transform = '';
        offcanvas.style.transition = '';
    }

    /**
     * Injects a decorative drag handle once. The DOM node lives inside the
     * panel, so it is removed automatically with a singleton offcanvas and
     * simply reused on the next open of a static one.
     *
     * @param {HTMLElement} offcanvas
     * @private
     */
    _ensureHandle(offcanvas) {
        if (!this.options.showHandle || offcanvas.querySelector(`.${this.options.handleClass}`)) {
            return;
        }

        const handle = document.createElement('span');
        handle.className = this.options.handleClass;
        handle.setAttribute('aria-hidden', 'true');
        offcanvas.prepend(handle);
    }

    /**
     * Maps the offcanvas position class to the closing gesture.
     *
     * @param {HTMLElement} offcanvas
     * @returns {{axis: ('x'|'y'), sign: number}|null}
     * @private
     */
    _getCloseDirection(offcanvas) {
        if (offcanvas.classList.contains('offcanvas-start')) return { axis: 'x', sign: -1 };
        if (offcanvas.classList.contains('offcanvas-end')) return { axis: 'x', sign: 1 };
        if (offcanvas.classList.contains('offcanvas-top')) return { axis: 'y', sign: -1 };
        if (offcanvas.classList.contains('offcanvas-bottom')) return { axis: 'y', sign: 1 };

        return null;
    }

    /**
     * Is the scroll container already at the edge towards which a closing swipe
     * would move? (No scroll container → always draggable.)
     *
     * @param {HTMLElement|null} scroller
     * @param {Object} direction
     * @returns {boolean}
     * @private
     */
    _isAtClosingEdge(scroller, direction) {
        if (!scroller) {
            return true;
        }

        return direction.sign > 0
            ? scroller.scrollTop <= 0                                                    // bottom sheet → swipe down at top
            : scroller.scrollTop + scroller.clientHeight >= scroller.scrollHeight - 1;   // top sheet → swipe up at bottom
    }

    /**
     * Finds the nearest vertically scrollable ancestor within the offcanvas.
     *
     * @param {HTMLElement} node
     * @param {HTMLElement} offcanvas
     * @returns {HTMLElement|null}
     * @private
     */
    _scrollableAncestor(node, offcanvas) {
        let element = node;

        while (element && element !== offcanvas.parentElement) {
            if (element.scrollHeight > element.clientHeight) {
                const overflowY = window.getComputedStyle(element).overflowY;
                if (overflowY === 'auto' || overflowY === 'scroll') {
                    return element;
                }
            }

            if (element === offcanvas) {
                break;
            }
            element = element.parentElement;
        }

        return null;
    }
}