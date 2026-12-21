import './page/zen-wizard-index';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

const { Module } = Shopware;

Module.register('zen-theme-horizon-wizard', {
    type: 'plugin',
    name: 'wizard',
    title: 'zen-theme-horizon-wizard.general.menuItem',
    description: 'zen-theme-horizon-wizard.general.description',
    color: '#1E6583',
    icon: 'regular-tools',

    snippets: {
        'de-DE': deDE,
        'en-GB': enGB,
    },

    routes: {
        index: {
            component: 'zen-theme-horizon-wizard-index',
            path: 'index',
            meta: {
                parentPath: 'zen.theme.horizon.index',
                privilege: 'theme.editor',
            },
        },
    },
});
