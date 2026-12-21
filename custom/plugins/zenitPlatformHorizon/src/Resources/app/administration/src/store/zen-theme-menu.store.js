Shopware.Store.register({
    id: 'zenThemeMenu',
    state: () => ({
        // theme opened in the theme manager detail
        openThemeKey: null,
        // theme menu entry id of the last clicked menu link
        clickedThemeId: null,
    }),
});
