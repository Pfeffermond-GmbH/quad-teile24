import template from './sw-admin-menu-item.html.twig';
import './sw-admin-menu-item.scss';

const {Component} = Shopware;
const registry = Component.getComponentRegistry();

// prevent registering this multiple times if multiple zenit themes are installed - the template
// blocks would otherwise be rendered once per theme
if (!registry.has('zen-admin-menu-item-override')) {
    Component.register('zen-admin-menu-item-override', {});

    Component.override('sw-admin-menu-item', {
        template,

        computed: {
            assetFilter() {
                return Shopware.Filter.getByName('asset');
            },

            // classes of a core list item, so group headings and the documentation link get its indentation
            zenListItemClass() {
                return ['sw-admin-menu__navigation-list-item', this.getElementClasses(this.entry.id)];
            },

            // menu before the redesign within 6.7 (flyouts), the theme menu links to its dashboard there instead of
            // showing its group headings in a third flyout
            zenIsLegacyMenu() {
                return !('leafLiClass' in this);
            },

            // route of the first sub item, the dashboard
            zenDashboardPath() {
                return this.entry?.zenIcon ? this.entry.children?.find((child) => child.path)?.path : undefined;
            },

            entryPath() {
                if (this.zenIsLegacyMenu && this.zenDashboardPath) {
                    return this.hasAccessToRoute(this.zenDashboardPath) ? this.zenDashboardPath : undefined;
                }

                return this.$super('entryPath');
            },

            getLinkToProp() {
                return this.zenIsLegacyMenu && this.zenDashboardPath
                    ? { name: this.zenDashboardPath }
                    : this.$super('getLinkToProp');
            },

            /**
             * Sub items of the theme menu item may point to routes of optional extensions (e.g. demodata),
             * those are hidden as long as the extension is not installed.
             *
             * @returns {Array}
             */
            showMenuItem() {
                return this.entry?.zenHeading || this.entry?.zenDocs ? true : this.$super('showMenuItem');
            },

            children() {
                const children = this.$super('children');

                // "zenIcon" marks the main entry of any zenit theme, the override is only registered once
                if (!this.entry?.zenIcon) {
                    return children;
                }

                if (this.zenIsLegacyMenu) {
                    return [];
                }

                return children.filter((child) => !child.path || this.$router.hasRoute(child.path));
            },

            // id of the theme menu this entry belongs to
            zenThemeId() {
                const id = this.entry?.zenIcon ? this.entry.id : this.entry?.parent;

                return id?.startsWith('zen-theme-') ? id : null;
            },

            zenIsOpenTheme() {
                const key = Shopware.Store.get('zenThemeMenu').openThemeKey;

                return !key || !this.zenThemeId || this.zenThemeId === `zen-theme-${key}`;
            },

            hasActiveChild() {
                if (!this.zenIsOpenTheme) {
                    return false;
                }

                if (!this.entry?.zenIcon) {
                    return this.$super('hasActiveChild');
                }

                return this.$super('hasActiveChild')
                    && this.children.some((child) => this.zenIsThemeEntryActive(child));
            },

            rowActive() {
                if (!this.zenIsOpenTheme || !this.$super('rowActive')) {
                    return false;
                }

                if (this.entry?.zenIcon) {
                    return this.hasActiveChild;
                }

                return !this.zenThemeId || this.zenIsThemeEntryActive(this.entry);
            },
        },

        mounted() {
            this.$el?.addEventListener?.('click', this.zenOnMenuClick);
        },

        beforeUnmount() {
            this.$el?.removeEventListener?.('click', this.zenOnMenuClick);
        },

        methods: {
            // remembers whether a link was clicked inside a theme menu, the innermost item wins
            zenOnMenuClick(event) {
                if (event.zenMenuHandled || !this.entry?.path) {
                    return;
                }

                event.zenMenuHandled = true;
                Shopware.Store.get('zenThemeMenu').clickedThemeId = this.entry.zenIcon ? null : this.zenThemeId;
            },

            // theme entries to core routes (e.g. CMS) are only active when clicked in this theme menu
            zenIsThemeEntryActive(entry) {
                if (!entry?.path || !this.activeRouteNames.has(entry.path)) {
                    return false;
                }

                if (entry.path.startsWith('zen.') || Shopware.Store.get('zenThemeMenu').openThemeKey) {
                    return true;
                }

                return Shopware.Store.get('zenThemeMenu').clickedThemeId === entry.parent;
            },
        },
    });
}
