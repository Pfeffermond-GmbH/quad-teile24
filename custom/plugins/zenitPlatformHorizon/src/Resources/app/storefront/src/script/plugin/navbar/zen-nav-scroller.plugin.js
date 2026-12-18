import Debouncer from 'src/helper/debouncer.helper';

export default class ZenNavScrollerPlugin extends window.PluginBaseClass {

    static options = {
        /**
         * CSS selector for the starting active item.
         * On initialization, the nav scroller will jump to this element and make it visible
         *
         * @type {String}
         */
        activeItemSelector: '.nav-item-{id}-link',

        /**
         * Id of the active element or parent element
         *
         * @type {string}
         */
        activeRootId: '',

        /**
         * CSS class which will be added to the .main-navigation / this.el
         *
         * @type {String}
         */
        mainNavigationClass: 'js-main-navigation-scroller',

        /**
         * CSS selector for the listing container
         *
         * @type {String}
         */
        containerSelector: '.container',

        /**
         * CSS selector for the element list container
         *
         * @type {String}
         */
        listContainerSelector: '.main-navigation-menu',

        /**
         * CSS selector for the element list
         *
         * @type {String}
         */
        listSelector: '.main-navigation-menu',

        /**
         * CSS class which will be added to the listing
         *
         * @type {String}
         */
        listClass: 'js-main-navigation-scroller-menu',

        /**
         * CSS class which will be added to every list item
         *
         * @type {String}
         */
        itemClass: 'js-main-navigation-scroller-link',

        /**
         * CSS class selector for the prev control
         *
         * @type {String}
         */
        prevControlSelector: '.main-navigation-scroller-controls-prev',

        /**
         * CSS class selector for the next control
         *
         * @type {String}
         */
        nextControlSelector: '.main-navigation-scroller-controls-next',

        /**
         * CSS class(es) which will be set for the prev control
         *
         * @type {array}
         */
        prevControlClass: ['btn', 'p-0', 'js-main-navigation-scroller-controls', 'left-control'],

        /**
         * CSS class(es) which will be set for the next control
         *
         * @type {array}
         */
        nextControlClass: ['btn', 'p-0', 'js-main-navigation-scroller-controls', 'right-control'],

        /**
         * Content of the js generated prev control.
         *
         * @type {String}
         */
        prevControlContent: '&#10094;',

        /**
         * Content of the js generated next control.
         *
         * @type {String}
         */
        nextControlContent: '&#10095;',

        /**
         * Amount of pixels the plugin should scroll per control button click.
         *
         * There is also an additional option:
         *
         * 'auto': the visible width will be taken.
         *
         * @type {String|Number}
         */
        scrollStep: 'auto',

        /**
         * Time in milliseconds the slide animation needs.
         *
         * @type {Number}
         */
        animationSpeed: 400,

        /**
         * Offset of the scroll position when we jump to the active item.
         *
         * @type {Number}
         */
        controlOffset: 50,

        resizeDebounceTime: 200,
    };

    init() {
        const opts = this.options;

        /**
         * The list container element of main-navigation
         *
         * @private
         * @property $listContainer
         * @type {element}
         */
        this._listContainer = this.el.querySelector(opts.listContainerSelector);
        if (!this._listContainer) return;

        /**
         * The list element of main-navigation
         *
         * @private
         * @property $list
         * @type {element}
         */
        this._list = this.el.querySelector(opts.listSelector);
        if (!this._list) return;

        /**
         * Length in pixel the nav has to scroll when clicked on a button.
         *
         * @private
         * @property scrollStep
         * @type {Number}
         */
        this._scrollStep = (opts.scrollStep === 'auto') ? this._list.offsetWidth / 2 : parseFloat(opts.scrollStep);

        // Initialises the template by adding classes to the existing elements and the creation of the buttons.
        this.initTemplate();

        // Registering window size and button events
        this.registerEvents();

        // waiting until fonts are ready and jumps to the active element
        document.fonts.ready.then(() => {
            // Updates the button visibility
            this.updateButtons();

            const selector = opts.activeItemSelector.replace('{id}', this.options.activeRootId);
            this._activeChild = this._list.querySelector(selector);

            if (this._activeChild) {
                this.jumpToElement(this._activeChild);
            }
        });
    }

    /**
     * Register the window resize listener.
     * Adds click/touch listeners for the navigation buttons.
     *
     * @public
     * @method registerEvents
     */
    registerEvents() {
        const clickEvent = 'click';

        window.addEventListener(
            'resize',
            Debouncer.debounce(
                this._onResize.bind(this),
                this.options.resizeDebounceTime
            )
        );

        this._prevControl.addEventListener(clickEvent, this.onPrevControlClick.bind(this));
        this._nextControl.addEventListener(clickEvent, this.onNextControlClick.bind(this));

        this._list.addEventListener( 'scroll', this.updateButtons.bind(this));

        this._list.addEventListener('keydown', (event) => {
            if (event.code === 'Tab' || event.keyCode === 9) {
                //setTimeout because otherwise the activeElement would not be updated yet
                setTimeout(() => {
                    const focusedElement = document.activeElement;
                    if (this._list.contains(focusedElement)) {
                        focusedElement.scrollIntoView({ behavior: "smooth", block: "end" });
                    }
                }, 0);
            }
        });
    }

    /**
     * Initialising the template and adding all necessary classes and
     * controls
     *
     * @public
     * @method initTemplate
     */
    initTemplate() {
        const opts = this.options;
        const _container = this.el.querySelector(opts.containerSelector);

        this.el.classList.add(opts.mainNavigationClass);
        this._list.classList.add(opts.listClass);

        // Adds the item class to every list item
        [...this._list.children].forEach(item => {
            item.classList.add(opts.itemClass);
        });

        // creates the control buttons if they are missing
        this._prevControl = this.el.querySelector(opts.prevControlSelector);
        if (!this._prevControl) {
            this._prevControl = document.createElement('button');
            const prevControlContent = document.createElement('span');
            prevControlContent.innerHTML = opts.prevControlContent;
            this._prevControl.appendChild(prevControlContent);
            _container.appendChild(this._prevControl);
        }
        this._prevControl.classList.add(...opts.prevControlClass);

        this._nextControl = this.el.querySelector(opts.nextControlSelector);
        if (!this._nextControl) {
            this._nextControl = document.createElement('button');
            const nextControlContent = document.createElement('span');
            nextControlContent.innerHTML = opts.nextControlContent;
            this._nextControl.appendChild(nextControlContent);
            _container.appendChild(this._nextControl);
        }
        this._nextControl.classList.add(...opts.nextControlClass);

        this.$emitter.publish('onInitTemplate');
    }

    /**
     * Updates the status of the buttons and toggles their visibility.
     *
     * @public
     * @method updateButtons
     */
    updateButtons() {
        const listContainerRect = this._listContainer.getBoundingClientRect();
        const listContainerWidth = Math.ceil(listContainerRect.width);
        const listWidth = this._list.scrollWidth;
        const scrollLeft = this._list.scrollLeft;

        if (scrollLeft > 0) {
            this._prevControl.style.display = 'block';
        } else {
            this._prevControl.style.display = 'none';
        }

        if (listWidth > listContainerWidth && scrollLeft < (listWidth - listContainerWidth)) {
            this._nextControl.style.display = 'block';
        } else {
            this._nextControl.style.display = 'none';
        }

        this.$emitter.publish('onUpdateButtons');
    }

    /**
     * Called when the window is resized.
     * Recalculates the width and scroll step.
     * Refreshes the button states.
     *
     * @public
     * @method _onResize
     */
    _onResize() {
        const opts = this.options;
        const listContainerRect = this._listContainer.getBoundingClientRect();
        const listContainerWidth = listContainerRect.width;

        if (opts.scrollStep === 'auto') {
            this._scrollStep = listContainerWidth / 2;
        }

        this.updateButtons();

        this.$emitter.publish('onResize');
    }

    /**
     * Called when the prev control button was clicked / touched.
     * Adds the negated offset step to the offset.
     *
     * @public
     * @method onPrevControlClick
     * @param event
     */
    onPrevControlClick(event) {
        event.preventDefault();
        this.addOffset(this._scrollStep * -1);

        this.$emitter.publish('onPrevControlClick');
    }

    /**
     * Called when next control button was clicked / touched.
     * Adds the offset step to the offset.
     *
     * @public
     * @method onNextControlClick
     * @param event
     */
    onNextControlClick (event) {
        event.preventDefault();
        this.addOffset(this._scrollStep);

        this.$emitter.publish('onNextControlClick');
    }

    /**
     * Adds the given offset relatively to the current offset.
     *
     * @public
     * @method addOffset
     * @param {Number} offset
     */
    addOffset(offset) {
        this.setOffset(this._list.scrollLeft + offset);

        this.$emitter.publish('onAddOffset');
    }

    /**
     * Sets the absolute scroll offset.
     * Min / Max the offset so the nav stays in bounds.
     *
     * @public
     * @method setOffset
     * @param {Number} offset
     * @param {Boolean} animate
     */
    setOffset(offset, animate) {
        const opts = this.options;
        const animationDuration = opts.animationSpeed;
        const listContainerRect = this._listContainer.getBoundingClientRect();
        const listContainerWidth = listContainerRect.width;
        const maxWidth = this._list.scrollWidth - listContainerWidth;
        const newPos = Math.max(0, Math.min(maxWidth, offset));

        if (animate !== false) {
            this._list.scrollTo({
                left: newPos,
                behavior: 'smooth'
            });

            setTimeout(() => {
                this.updateButtons();
            }, animationDuration);
            return;
        }

        this._list.scrollTo({
            left: newPos
        });

        this.updateButtons();

        this.$emitter.publish('onSetOffset');
    }

    /**
     * Jumps to the given active element on plugin initialisation.
     *
     * @public
     * @method jumpToElement
     */
    jumpToElement(element) {
        const opts = this.options;
        const listContainerRect = this._listContainer.getBoundingClientRect();
        const listContainerWidth = listContainerRect.width;
        const listScrollLeft = this._list.scrollLeft;
        const elementRect = element.getBoundingClientRect();
        const elementLeftPos = element.offsetLeft;
        const elementRightPos = elementLeftPos + elementRect.width;

        let newPos;

        if (elementLeftPos > listScrollLeft && elementRightPos > (listScrollLeft + listContainerWidth)) {
            newPos = elementRightPos - listContainerWidth + opts.controlOffset;
        } else {
            newPos = Math.min(elementLeftPos, listScrollLeft);
        }

        this.setOffset(newPos, false);

        this.$emitter.publish('onJumpToElement');
    }
}
