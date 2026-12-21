const { Component } = Shopware;
const registry = Component.getComponentRegistry();

// prevent registering this multiple times if multiple zenit themes are installed
if (!registry.has('zen-search-bar-theme-config-override')) {
    Component.register('zen-search-bar-theme-config-override', {});

    Component.override('sw-search-bar', {
        // theme_config is deliberately hidden from the global type dropdown everywhere
        // (hideOnGlobalSearchBar) since it only makes sense on the theme detail page - but core's
        // dropdown filter drops it unconditionally, so once switched away from it there, there's no
        // way back to it through the dropdown. Re-add it, but only for this page's own search bar
        // instance (recognizable by initialSearchType), not the app-wide one.
        mounted() {
            if (this.initialSearchType !== 'theme_config') {
                return;
            }

            const themeConfigType = this.searchTypeService.getTypeByName('theme_config');

            if (themeConfigType && !this.typeSelectResults.includes(themeConfigType)) {
                this.typeSelectResults.push(themeConfigType);
            }
        },

        methods: {
            getEntityIconName(entityName) {
                if (entityName === 'theme_config') {
                    return 'regular-tools';
                }

                return this.$super('getEntityIconName', entityName);
            },

            getEntityIcon(entityName) {
                if (entityName === 'theme_config') {
                    return 'regular-tools';
                }

                return this.$super('getEntityIcon', entityName);
            },

            getEntityIconColor(entityName) {
                // currentSearchType is a string on initial load (initialSearchType prop) but core's
                // own setSearchType() re-assigns it to the whole type object on a dropdown click, so
                // this needs to accept both forms - see sw-search-bar's setSearchType().
                const resolvedEntityName = entityName && typeof entityName === 'object' ? entityName.entityName : entityName;

                if (resolvedEntityName === 'theme_config') {
                    return '#1E6583';
                }

                return this.$super('getEntityIconColor', entityName);
            },
        },
    });
}
