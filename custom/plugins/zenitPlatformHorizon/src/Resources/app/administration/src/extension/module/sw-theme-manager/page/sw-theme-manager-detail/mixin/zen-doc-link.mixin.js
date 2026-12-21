import { zenBuildDocUrl } from '../../../../../../utility/zen-theme-doc-url.util';

export const zenDocLinkMethods = {
    zenGetDocUrl(tabName, blockName, sectionName) {
        const isGerman = (Shopware.Store.get('session').currentLocale || '').startsWith('de');

        return zenBuildDocUrl(isGerman, tabName, blockName, sectionName);
    },
};
