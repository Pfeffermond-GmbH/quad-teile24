import './component/zen-font-google-import-modal';
import './component/zen-font-select';
import './component/zen-font-table';
import './page/zen-font-list';
import './page/zen-font-detail';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

const { Module } = Shopware;

Module.register('zen-theme-horizon-font', {
    type: 'plugin',
    name: 'font',
    title: 'zen-theme-horizon-font.general.menuItem',
    description: 'zen-theme-horizon-font.general.description',
    color: '#1E6583',
    icon: 'regular-tools',
    entity: 'zen_font',

    snippets: {
        'de-DE': deDE,
        'en-GB': enGB,
    },

    routes: {
        index: {
            component: 'zen-theme-horizon-font-list',
            path: 'index',
            meta: {
                parentPath: 'zen.theme.horizon.index',
                privilege: 'media.viewer',
            },
        },
        detail: {
            component: 'zen-theme-horizon-font-detail',
            path: 'detail/:id',
            meta: {
                parentPath: 'zen.theme.horizon.font.index',
                privilege: 'media.viewer',
            },
        },
    },
});
