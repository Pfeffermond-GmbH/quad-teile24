import './page/zen-demodata-index';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

const { Module } = Shopware;

Module.register('zen-theme-horizon-demodata', {
    type: 'plugin',
    name: 'demodata',
    title: 'zen-theme-horizon-demodata.general.menuItem',
    description: 'zen-theme-horizon-demodata.general.description',
    color: '#1E6583',
    icon: 'regular-tools',

    snippets: {
        'de-DE': deDE,
        'en-GB': enGB,
    },

    routes: {
        index: {
            component: 'zen-theme-horizon-demodata-index',
            path: 'index',
            meta: {
                parentPath: 'zen.theme.horizon.index',
                privilege: 'theme.editor',
            },
        },
        config: {
            component: 'zen-theme-horizon-demodata-index',
            path: 'config',
            meta: {
                parentPath: 'zen.theme.horizon.index',
                privilege: 'theme.editor',
                zenMode: 'config',
            },
        },
    },

    settingsItem: [{
        name: 'zen-theme-horizon-demodata',
        to: 'zen.theme.horizon.demodata.index',
        group: 'plugins',
        icon: 'regular-tools',
        iconComponent: 'zen-theme-horizon-settings-icon',
        label: 'zen-theme-horizon-demodata.general.menuItem',
        privilege: 'theme.editor',
    }],
});