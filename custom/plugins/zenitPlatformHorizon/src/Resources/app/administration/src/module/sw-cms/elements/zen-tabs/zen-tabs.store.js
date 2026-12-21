/**
 * The active tab in the cms editor, shared by the tab bar (element) and the content (block).
 * It is ui state only and not saved.
 */
if (!Shopware.Store.list().includes('zenTabs')) {
    Shopware.Store.register({
        id: 'zenTabs',

        state: () => ({
            // block id => tab id
            activeTabs: {},
        }),

        actions: {
            setActiveTab(blockId, tabId) {
                this.activeTabs = { ...this.activeTabs, [blockId]: tabId };
            },
        },
    });
}
