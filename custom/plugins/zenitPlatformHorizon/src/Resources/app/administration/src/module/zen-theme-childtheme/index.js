import './page/zen-childtheme-index';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

const { Module } = Shopware;

Module.register('zen-theme-horizon-childtheme', {
    type: 'plugin',
    name: 'childtheme',
    title: 'zen-theme-horizon-childtheme.general.menuItem',
    description: 'zen-theme-horizon-childtheme.general.description',
    color: '#1E6583',
    icon: 'regular-tools',

    snippets: {
        'de-DE': deDE,
        'en-GB': enGB,
    },

    routes: {
        index: {
            component: 'zen-theme-horizon-childtheme-index',
            path: 'index',
            meta: {
                parentPath: 'zen.theme.horizon.index',
                privilege: 'theme.creator',
            },
        },
    },
});
