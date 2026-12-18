import './page/zen-theme-index';
import './component/zen-theme-settings-icon';
import './component/form/zen-theme-alert-translation';
import './component/form/zen-theme-alert-info';

const { Module } = Shopware;

Module.register('zen-theme-horizon', {
    type: 'plugin',
    name: 'theme',
    title: 'zen-theme-horizon.general.mainMenuItemGeneral',
    description: 'zen-theme-horizon.general.descriptionTextModule',
    color: '#1E6583',
    icon: 'regular-tools',

    routes: {
        index: {
            component: 'zen-theme-horizon-index',
            path: 'index',
            meta: {
                privilege: 'theme.editor',
            },
        }
    },

    navigation: [{
        label: 'zen-theme-horizon.general.mainMenuItemGeneral',
        color: '#1E6583',
        path: 'zen.theme.horizon.index',
        icon: 'regular-tools',
        position: 100,
        parent: 'sw-content'
    }],

    settingsItem: [{
        name: 'zen-theme-horizon-dashboard',
        to: 'zen.theme.horizon.index',
        group: 'plugins',
        icon: 'regular-tools',
        iconComponent: 'zen-theme-horizon-settings-icon',
        label: 'zen-theme-horizon.general.settingsMenuItemDashboard',
        privilege: 'theme.editor',
    }, {
        name: 'zen-theme-horizon-settings',
        to: { name: 'sw.extension.config', params: { namespace: 'zenitPlatformHorizon' } },
        group: 'plugins',
        iconComponent: 'zen-theme-horizon-settings-icon',
        label: 'zen-theme-horizon.general.settingsMenuItemSettings',
        privilege: 'system.plugin_maintain',
    }]
});
