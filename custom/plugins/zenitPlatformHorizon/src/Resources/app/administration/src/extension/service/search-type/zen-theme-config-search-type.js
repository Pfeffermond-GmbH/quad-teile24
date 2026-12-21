const { Component } = Shopware;
const searchTypeService = Shopware.Service('searchTypeService');
const registry = Component.getComponentRegistry();

// prevent registering this multiple times if multiple zenit themes are installed
if (!registry.has('zen-theme-config-search-type-override')) {
    Component.register('zen-theme-config-search-type-override', {});

    searchTypeService.upsertType('theme_config', {
        entityName: 'theme_config',
        entityService: 'zenThemeConfigSearchApiService',
        placeholderSnippet: 'zen-theme-horizon.extension.search.placeholder',
        listingRoute: 'sw.theme.manager.index',
        // only usable on the theme detail page
        hideOnGlobalSearchBar: true,
    });
}
