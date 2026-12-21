const {Component} = Shopware;
const registry = Component.getComponentRegistry();

// prevent registering this multiple times if multiple zenit themes are installed
if (!registry.has('zen-admin-menu-override')) {
    Component.register('zen-admin-menu-override', {});

    Component.override('sw-admin-menu', {
        methods: {
            /**
             * Only exists in the menu before the redesign within 6.7: the theme menu opens no flyout with its sub
             * items there, it links to its dashboard instead (see sw-admin-menu-item override)
             */
            onSubMenuItemEnter(entry, event, ...args) {
                return this.$super('onSubMenuItemEnter', entry?.zenIcon ? { ...entry, children: [] } : entry, event, ...args);
            },
        },
    });
}
