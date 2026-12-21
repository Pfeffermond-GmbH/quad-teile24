import './zen-grid.mixin';
import './component/sw-cms-zen-grid';
import './component/sw-cms-zen-grid-presets';
import './component/sw-cms-zen-grid-toolbar';
import './component/sw-cms-zen-grid-block';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);
