import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

import './app/component/structure/sw-admin-menu-item';

import './module/sw-cms/component/sw-cms-page-form';
import './module/sw-cms/component/sw-cms-block/sw-cms-block-layout-config';
import './module/sw-theme-manager/page/sw-theme-manager-detail';
import './module/sw-extension/component/sw-extension-card-base';