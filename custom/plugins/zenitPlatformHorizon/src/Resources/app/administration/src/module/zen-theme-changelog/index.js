import './page/zen-changelog-index';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

const { Module } = Shopware;

Module.register('zen-theme-horizon-changelog', {
    type: 'plugin',
    name: 'changelog',
    title: 'zen-theme-horizon-changelog.general.menuItem',
    description: 'zen-theme-horizon-changelog.general.description',
    color: '#1E6583',
    icon: 'regular-tools',

    snippets: {
        'de-DE': deDE,
        'en-GB': enGB,
    },

    routes: {
        index: {
            component: 'zen-theme-horizon-changelog-index',
            path: 'index',
            meta: {
                parentPath: 'zen.theme.horizon.index',
                privilege: 'theme.editor',
            },
        },
    },
});
