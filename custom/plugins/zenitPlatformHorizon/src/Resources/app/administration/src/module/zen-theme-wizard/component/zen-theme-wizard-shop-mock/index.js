import template from './zen-theme-wizard-shop-mock.html.twig';
import './zen-theme-wizard-shop-mock.scss';

const { Component } = Shopware;
const httpClient = Shopware.Application.getContainer('init').httpClient;

const ICON_NAMES = ['search', 'heart', 'avatar', 'bag'];

// placed by the top bar's own rules, not in the nav row
const EXTRA_ICON_NAMES = ['more', 'x'];

const PRODUCT_IMAGES = [
    'wizard-designer-floor-lamp-02-detail.webp',
    'wizard-chronograph-watch-01-cover.webp',
    'wizard-heavy-hoodie-02.webp',
];

const HERO_IMAGE = 'preview-large-1.webp';

// mirrors zen-layout-style: whether a section's content runs edge to edge ('full') and whether its
// background does (bgFull, only false for 'boxed')
const LAYOUT_MODES = {
    boxed: { header: false, body: false, footer: false, bgFull: false },
    'full-width-boxed': { header: false, body: false, footer: false, bgFull: true },
    'full-width-header': { header: true, body: false, footer: false, bgFull: true },
    'full-width-header-footer': { header: true, body: false, footer: true, bgFull: true },
    'full-width': { header: true, body: true, footer: true, bgFull: true },
};

/**
 * @zenit - Stylised shop skeleton of the wizard steps, it shows the theme's current state.
 */
// the setting (prop) -> the part of the mock-up it changes
const POP_GROUPS = {
    backgroundColor: 'page',
    containerColor: 'container',
    primaryColor: 'primary',
    secondaryColor: 'secondary',
    layoutStyle: 'layout',
    headerStyle: 'header',
    searchStyle: 'header',
    logoPosition: 'header',
    logoUrl: 'header',
    topBarStyle: 'topbar',
    subnavigationStyle: 'submenu',
    iconSet: 'icons',
    buttonRadius: 'buttons',
    elementRadius: 'media',
    inputRadius: 'sort',
};
const POP_DURATION = 900;

Component.register('zen-theme-wizard-shop-mock', {
    template,

    inject: ['loginService'],

    props: {
        backgroundColor: {
            type: String,
            required: false,
            default: null,
        },
        containerColor: {
            type: String,
            required: false,
            default: null,
        },
        primaryColor: {
            type: String,
            required: false,
            default: null,
        },
        secondaryColor: {
            type: String,
            required: false,
            default: null,
        },
        buyButtonColor: {
            type: String,
            required: false,
            default: null,
        },
        layoutStyle: {
            type: String,
            required: false,
            default: null,
        },
        headerStyle: {
            type: String,
            required: false,
            default: null,
        },
        searchStyle: {
            type: String,
            required: false,
            default: null,
        },
        topBarStyle: {
            type: String,
            required: false,
            default: null,
        },
        // 'flyout' or 'dropdown', null reads as 'flyout' like the field's default
        subnavigationStyle: {
            type: String,
            required: false,
            default: null,
        },
        showSubmenu: {
            type: Boolean,
            required: false,
            default: false,
        },
        // only the header, no hero, listing or footer (Header step)
        truncated: {
            type: Boolean,
            required: false,
            default: false,
        },
        iconSet: {
            type: String,
            required: false,
            default: 'feather',
        },
        buttonRadius: {
            type: [String, Number],
            required: false,
            default: null,
        },
        elementRadius: {
            type: [String, Number],
            required: false,
            default: null,
        },
        inputRadius: {
            type: [String, Number],
            required: false,
            default: null,
        },
        logoUrl: {
            type: String,
            required: false,
            default: null,
        },
        logoPosition: {
            type: String,
            required: false,
            default: 'left',
        },
    },

    data() {
        return {
            iconObjectUrls: {},
            popping: {},
        };
    },

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },

        // only icons that finished loading, the search icon is left out while the search field is shown
        iconPaths() {
            const names = this.searchStyle === 'default' ? ICON_NAMES.filter((name) => name !== 'search') : ICON_NAMES;
            return names.map((icon) => this.iconObjectUrls[icon]).filter(Boolean);
        },

        searchIconPath() {
            return this.iconObjectUrls.search ?? null;
        },

        topBarToggleIconPath() {
            return this.iconObjectUrls.more ?? null;
        },

        topBarCloseIconPath() {
            return this.iconObjectUrls.x ?? null;
        },

        layoutMode() {
            return LAYOUT_MODES[this.layoutStyle] ?? LAYOUT_MODES['full-width'];
        },

        // only the single-line header has the navigation in the logo row
        navInline() {
            return this.headerStyle === 'single-line';
        },

        // only the 'default' search is a field in the header row
        searchInHeader() {
            return this.searchStyle === 'default';
        },

        /**
         * Which of logo / navigation / search / shop navigation sits in which zone, derived from header.html.twig.
         * Only header, logo position and search style are modelled.
         *
         * @return {Array<{name: string, items: string[]}>}
         */
        headerZones() {
            const search = this.searchInHeader ? ['search'] : [];
            const nav = this.navInline ? ['nav'] : [];
            let start;
            let center;
            let end;

            if (this.logoPosition === 'center') {
                // logo centred absolutely, the navigation takes the left zone when inline, else the search
                start = this.navInline ? nav : search;
                center = ['logo'];
                end = this.navInline ? [...search, 'actions'] : ['actions'];
            } else if (this.logoPosition === 'right') {
                start = ['actions', ...search];
                center = nav;
                end = ['logo'];
            } else {
                start = ['logo', ...nav];
                // no room to centre the search next to an inline navigation
                center = this.navInline ? [] : search;
                end = this.navInline ? [...search, 'actions'] : ['actions'];
            }

            return [
                { name: 'start', items: start },
                { name: 'center', items: center },
                { name: 'end', items: end },
            ];
        },

        /**
         * The top bar strip only shows when permanently open ('default', 'collapsible').
         */
        showTopBar() {
            return ['default', 'collapsible'].includes(this.topBarStyle);
        },

        // a two-line header folds the bar's items into the logo row, only the slider stays
        showTopBarSides() {
            return this.headerStyle !== 'two-line';
        },

        showTopBarClose() {
            return this.showTopBar && this.topBarStyle === 'collapsible';
        },

        showTopBarToggle() {
            return ['expandable', 'collapsible', 'offcanvas'].includes(this.topBarStyle);
        },

        // two-line header: a hint of the bar's items moves into the shop navigation
        topBarMerged() {
            return this.headerStyle === 'two-line' && this.topBarStyle !== 'hidden';
        },

        productImagePaths() {
            return PRODUCT_IMAGES.map(
                (file) => this.assetFilter(`/zenitplatformhorizon/administration/static/img/wizard/products/${file}`),
            );
        },

        heroImagePath() {
            return this.assetFilter(`/zenitplatformhorizon/administration/static/img/cms/${HERO_IMAGE}`);
        },
    },

    watch: {
        iconSet: {
            immediate: true,
            handler() {
                this.loadIcons();
            },
        },
    },

    created() {
        this.popTimers = {};

        Object.entries(POP_GROUPS).forEach(([prop, group]) => {
            this.$watch(() => this[prop], () => this.pop(group));
        });
    },

    beforeUnmount() {
        Object.values(this.popTimers).forEach((timer) => clearTimeout(timer));
        this.revokeIconObjectUrls();
    },

    methods: {
        popClass(...groups) {
            return { 'is--pop': groups.some((group) => this.popping[group]) };
        },

        pop(group) {
            clearTimeout(this.popTimers[group]);
            this.popping = { ...this.popping, [group]: false };

            this.$nextTick(() => {
                this.popping = { ...this.popping, [group]: true };
                this.popTimers[group] = setTimeout(() => {
                    this.popping = { ...this.popping, [group]: false };
                }, POP_DURATION);
            });
        },

        // content boxed while the background reaches the edge (e.g. the body under 'full-width-header')
        contentBoxed(section) {
            return this.layoutMode.bgFull && !this.layoutMode[section];
        },

        async loadIcons() {
            const iconSet = this.iconSet;

            const entries = await Promise.all([...ICON_NAMES, ...EXTRA_ICON_NAMES].map(async (icon) => {
                try {
                    const response = await httpClient.get(`/zen/theme/horizon/icon-preview/${iconSet}/${icon}`, {
                        headers: { Authorization: `Bearer ${this.loginService.getToken()}` },
                        responseType: 'blob',
                    });

                    return [icon, URL.createObjectURL(response.data)];
                } catch {
                    return [icon, null];
                }
            }));

            // only apply the result that still matches the selection
            if (iconSet !== this.iconSet) {
                entries.forEach(([, url]) => url && URL.revokeObjectURL(url));
                return;
            }

            this.revokeIconObjectUrls();
            this.iconObjectUrls = Object.fromEntries(entries);
        },

        revokeIconObjectUrls() {
            Object.values(this.iconObjectUrls).forEach((url) => url && URL.revokeObjectURL(url));
        },
    },
});