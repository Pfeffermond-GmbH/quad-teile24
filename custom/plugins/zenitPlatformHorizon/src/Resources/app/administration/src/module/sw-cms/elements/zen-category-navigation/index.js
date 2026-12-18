import './component';
import './config';
import './preview';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);

const Criteria = Shopware.Data.Criteria;
const criteria = new Criteria();

Shopware.Service('cmsService').registerCmsElement({
    name: 'zen-category-navigation',
    label: 'sw-cms.elements.zenCategoryNavigation.label',
    component: 'sw-cms-el-zen-category-navigation',
    configComponent: 'sw-cms-el-config-zen-category-navigation',
    previewComponent: 'sw-cms-el-preview-zen-category-navigation',
    defaultConfig: {
        category: {
            source: 'static',
            value: null,
            entity: {
                name: 'category',
                criteria: criteria
            }
        },
        mode: {
            source: 'static',
            value: 'default',
        }
    },
});
