import './page/sw-settings-security-view';

Shopware.Module.register('sw-settings-security', {
    type: 'plugin',
    name: 'settings-security',
    title: 'sw-settings-security.general.mainMenuItemGeneral',
    description: 'sw-settings-security.general.description',
    version: '1.0.0',
    targetVersion: '1.0.0',
    color: 'var(--color-icon-secondary-default)',
    icon: 'regular-cog',
    favicon: 'icon-module-settings.png',

    routes: {
        index: {
            component: 'sw-settings-security-view',
            path: 'index',
            meta: {
                parentPath: 'sw.settings.index',
                privilege: 'admin',
            },
        },
    },

    settingsItem: [
        {
            group: 'plugins',
            to: 'sw.settings.security.index',
            icon: 'regular-shield',
            name: 'sw-settings-security.general.mainMenuItemGeneral',
        },
    ],
});
