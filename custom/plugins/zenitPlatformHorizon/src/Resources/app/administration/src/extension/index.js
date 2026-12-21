import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

import '../store/zen-cms-clipboard.store';
import '../store/zen-theme-menu.store';

import './app/component/structure/sw-admin-menu';
import './app/component/structure/sw-admin-menu-item';

import './service/search-type/zen-theme-config-search-type';
import './service/api/zen-theme-config-search-api.service';
import './component/structure/sw-search-bar';
import './component/structure/sw-search-bar-item';

import './module/sw-cms/component/sw-cms-page-form';
import './module/sw-cms/component/sw-cms-block/sw-cms-block-layout-config';
import './module/sw-cms/component/sw-cms-slot';
import './module/sw-cms/component/sw-cms-sidebar';
import './module/sw-cms/component/sw-cms-sidebar-clipboard';
import './module/sw-cms/component/sw-cms-sidebar/sw-cms-sidebar-nav-element';
import './module/sw-theme-manager/page/sw-theme-manager-detail';
import './module/sw-cms/element/product-slider';
import './module/sw-cms/element/product-listing';
import './module/sw-extension/page/sw-extension-config/sw-extension-config.scss';