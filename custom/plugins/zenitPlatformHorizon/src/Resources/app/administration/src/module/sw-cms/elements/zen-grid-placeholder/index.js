import './component';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

Shopware.Service('cmsService').registerCmsElement({
    name: 'zen-grid-placeholder',
    label: 'sw-cms.elements.zenGridPlaceholder.label',
    component: 'sw-cms-el-zen-grid-placeholder',
    previewComponent: 'sw-cms-el-preview-zen-grid-placeholder'
});
