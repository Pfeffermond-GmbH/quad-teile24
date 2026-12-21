import template from './zen-carousel.html.twig';
import './zen-carousel.scss';

const { Component } = Shopware;

// smallest drag that still counts as a flick when the release has no speed
const DRAG_THRESHOLD = 40;
// dots shown at most, around the active item
const DOT_WINDOW = 5;
// how far a neighbouring card sits from the active one, in percent of a card's width
const NEIGHBOUR_SHIFT = 14;
// how far the release speed carries the carousel on
const DRAG_MOMENTUM_MS = 150;
const DRAG_MAX_VELOCITY = 1.4;

const DRAG_MIN_SPAN_MS = 50;
const DRAG_MAX_STEPS = 2;

/**
 * An endless carousel: the active card in the middle, its neighbours tucked behind. It follows a
 * drag, a flick carries it on, and it moves with the arrow keys.
 *
 */
Component.register('zen-carousel', {
    template,

    props: {
        items: {
            type: Array,
            required: true,
        },
        activeIndex: {
            type: Number,
            required: false,
            default: 0,
        },
        // the property that tells the items apart and the one that names them
        itemKey: {
            type: String,
            required: false,
            default: 'name',
        },
        itemLabel: {
            type: String,
            required: false,
            default: 'label',
        },
        // names the list for assistive technology
        label: {
            type: String,
            required: false,
            default: '',
        },
        showDots: {
            type: Boolean,
            required: false,
            default: true,
        },
    },

    emits: ['select', 'confirm'],

    data() {
        return {
            isDragging: false,
            dragX: 0,
            dragStartX: 0,
            dragMoved: false,
            dragSamples: [],
            slidePx: 260,
        };
    },

    computed: {
        activeItem() {
            return this.items[this.activeIndex] ?? null;
        },

        // how far the drag has moved the cards, in slides (negative: towards the next one)
        dragProgress() {
            return this.dragX / this.slidePx;
        },

        // at most a few dots, around the active item
        dots() {
            const count = this.items.length;
            const size = Math.min(DOT_WINDOW, count);
            const start = Math.min(Math.max(this.activeIndex - Math.floor(size / 2), 0), count - size);

            return this.items.slice(start, start + size).map((item, offset) => ({ item, index: start + offset }));
        },
    },

    methods: {
        select(index) {
            this.$emit('select', index);
        },

        next() {
            this.select(this.activeIndex + 1);
        },

        previous() {
            this.select(this.activeIndex - 1);
        },

        // dragging the stage moves the cards along, a long enough drag flips to the next/previous item
        onDragStart(event) {
            if (event.pointerType === 'mouse' && event.button !== 0) {
                return;
            }

            // one slide is the distance between two card centres, so the cards follow the pointer
            this.slidePx = (this.$refs.stage?.offsetWidth ?? 620) * (NEIGHBOUR_SHIFT / 100);
            this.isDragging = true;
            this.dragMoved = false;
            this.dragStartX = event.clientX;
            this.dragX = 0;
            this.dragSamples = [{ x: event.clientX, time: performance.now() }];
        },

        onDragMove(event) {
            if (!this.isDragging) {
                return;
            }

            this.dragX = event.clientX - this.dragStartX;

            const now = performance.now();

            this.dragSamples = [
                ...this.dragSamples.filter((sample) => now - sample.time < 100),
                { x: event.clientX, time: now },
            ];

            if (Math.abs(this.dragX) > 5) {
                this.dragMoved = true;
                event.currentTarget.setPointerCapture?.(event.pointerId);
            }
        },

        // The release speed carries the carousel on, so a quick swipe runs through several items and
        // a slow drag settles on the nearest one.
        onDragEnd() {
            if (!this.isDragging) {
                return;
            }

            const first = this.dragSamples[0];
            const last = this.dragSamples[this.dragSamples.length - 1];
            const velocity = last && first && last.time > first.time
                ? Math.max(
                    -DRAG_MAX_VELOCITY,
                    Math.min(DRAG_MAX_VELOCITY, (last.x - first.x) / Math.max(last.time - first.time, DRAG_MIN_SPAN_MS)),
                )
                : 0;

            // the carousel settles on the card that sits in the middle by then: the distance dragged counts in
            // full, only the extra the release speed adds is capped
            const momentum = Math.max(-DRAG_MAX_STEPS, Math.min(DRAG_MAX_STEPS, (velocity * DRAG_MOMENTUM_MS) / this.slidePx));
            let steps = -Math.round(this.dragX / this.slidePx + momentum);

            if (steps === 0 && Math.abs(this.dragX) >= DRAG_THRESHOLD) {
                steps = this.dragX < 0 ? 1 : -1;
            }

            this.isDragging = false;
            this.dragX = 0;
            this.dragSamples = [];

            if (steps !== 0) {
                this.select(this.activeIndex + steps);
            }
        },

        // a drag that ends on a card must not count as a click on it
        onCardClick(index) {
            if (this.dragMoved) {
                this.dragMoved = false;

                return;
            }

            this.select(index);
        },

        // keeps a card's position within half the carousel either way, so a long drag wraps round
        wrapPosition(position) {
            const count = this.items.length;

            return ((((position + count / 2) % count) + count) % count) - count / 2;
        },

        offsetOf(index) {
            const count = this.items.length;
            let offset = (index - this.activeIndex) % count;

            if (offset > count / 2) {
                offset -= count;
            } else if (offset < -count / 2) {
                offset += count;
            }

            return offset;
        },

        // A card's look is a function of its (fractional) distance from the middle, so while
        // dragging each card moves on its own: the active one shrinks back and tucks behind,
        // the next one grows into the middle. Nothing but the position changes when it settles.
        cardStyle(index) {
            const position = this.wrapPosition(this.offsetOf(index) + this.dragProgress);
            const distance = Math.abs(position);
            const sign = Math.sign(position);

            const scale = distance <= 1
                ? 1.06 - 0.16 * distance
                : 0.9 - 0.05 * (Math.min(distance, 2) - 1);
            const translate = distance <= 1
                ? distance * NEIGHBOUR_SHIFT
                : NEIGHBOUR_SHIFT - 5 * (Math.min(distance, 2) - 1);
            const opacity = distance <= 1
                ? 1 - 0.38 * distance
                : Math.max(0, 0.62 * (2 - distance));

            return {
                zIndex: 3 - Math.min(Math.round(distance), 2),
                opacity,
                pointerEvents: distance >= 1.5 ? 'none' : 'auto',
                transform: `translateX(calc(${sign * translate}% + var(--zen-carousel-pull, 0%) * ${sign})) rotate(${sign * Math.min(distance, 1) * 4}deg) scale(${scale})`,
            };
        },
    },
});