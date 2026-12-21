import './page/zen-backup-index';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

const { Module } = Shopware;

Module.register('zen-theme-horizon-backup', {
    type: 'plugin',
    name: 'backup',
    title: 'zen-theme-horizon-backup.general.menuItem',
    description: 'zen-theme-horizon-backup.general.description',
    color: '#1E6583',
    icon: 'regular-tools',

    snippets: {
        'de-DE': deDE,
        'en-GB': enGB,
    },

    routes: {
        index: {
            component: 'zen-theme-horizon-backup-index',
            path: 'index',
            meta: {
                parentPath: 'zen.theme.horizon.index',
                privilege: 'theme.editor',
            },
        },
    },
});
