import template from './zen-preview-tile.html.twig';
import './zen-preview-tile.scss';

const { Component } = Shopware;

// once someone has scrolled a preview by hand, the hint on the indicator is no longer needed
let hasScrolledOnce = false;

/**
 * A preview in a frame. A tall image scrolls through on hover, or with `manual` the visitor
 * scrolls it freely with the wheel while a scroll indicator replaces the cursor. The default slot
 * lays content over the tile, such as a zen-badge-list.
 */
Component.register('zen-preview-tile', {
    template,

    props: {
        src: {
            type: String,
            required: true,
        },
        alt: {
            type: String,
            required: false,
            default: '',
        },
        selected: {
            type: Boolean,
            required: false,
            default: false,
        },
        scrollable: {
            type: Boolean,
            required: false,
            default: true,
        },
        // no automatic scroll, the wheel scrolls the image (while it is scrollable)
        manual: {
            type: Boolean,
            required: false,
            default: false,
        },
        // no frame of its own, for a tile that sits in a frame already
        bare: {
            type: Boolean,
            required: false,
            default: false,
        },
    },

    data() {
        return {
            isHinting: false,
        };
    },

    watch: {
        // a card that was scrolled goes back to the top once it is no longer the active one
        scrollable(value) {
            if (!value && this.manual) {
                this.$refs.scroller?.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },
    },

    methods: {
        onScroll(event) {
            if (event.target.scrollTop > 0) {
                hasScrolledOnce = true;
                this.isHinting = false;
            }
        },

        // the way back up uses the delay of the base transition
        onMouseLeave(event) {
            const image = event.currentTarget.querySelector('img');

            if (image) {
                image.style.transitionDelay = '';
            }
        },

        // the indicator follows the pointer, mapped to the tile's own pixels as the tile may be scaled
        moveIndicator(event) {
            const indicator = this.$refs.indicator;

            if (!indicator) {
                return;
            }

            const rect = this.$el.getBoundingClientRect();
            const ratio = rect.width ? this.$el.offsetWidth / rect.width : 1;

            indicator.style.setProperty('--zen-indicator-x', `${(event.clientX - rect.left) * ratio}px`);
            indicator.style.setProperty('--zen-indicator-y', `${(event.clientY - rect.top) * ratio}px`);
        },

        // the scroll on hover waits a moment, but not when the screenshot is still on its way back:
        // coming in again while it is scrolled just carries on
        onMouseEnter(event) {
            if (this.manual) {
                this.isHinting = !hasScrolledOnce;
                this.moveIndicator(event);

                return;
            }

            const image = event.currentTarget.querySelector('img');

            if (!image) {
                return;
            }

            const offset = new DOMMatrixReadOnly(window.getComputedStyle(image).transform).m42;

            image.style.transitionDelay = Math.abs(offset) > 1 ? '0s' : '';
        },
    },
});
