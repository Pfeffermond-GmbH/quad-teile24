import zenThemeJson from '../../../../theme.json';

const zenDocBaseUrl = 'https://themedocs.zenit.design';

/**
 * Mirrors the URL-slug generation used by themedocs
 *
 * @param {string} label
 * @returns {string}
 */
function zenSlugify(label) {
    if (typeof label !== 'string') {
        return '';
    }

    return label
        .toLowerCase()
        .replace(/ß/g, 'ss')
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '') // strip combining diacritical marks (ä -> a, é -> e, ...)
        .replace(/[^a-z0-9-]+/g, '-')
        .replace(/-+/g, '-')
        .replace(/^-|-$/g, '');
}

/**
 * @param {boolean} isGerman
 * @param {string} tabName
 * @param {string} blockName
 * @param {string} sectionName
 * @returns {string|null}
 */
export function zenBuildDocUrl(isGerman, tabName, blockName, sectionName) {
    const labelLocale = isGerman ? 'de-DE' : 'en-GB';

    // tab/block/section labels can carry a ' | '-separated sublabel (see replaceText(),
    // which does the same for sections at display time) - that sublabel must never end
    // up in the doc URL, only the actual label before it
    const zenLabelWithoutSublabel = (label) => {
        return typeof label === 'string' ? label.split(' | ')[0] : label;
    };

    // fields without an explicit 'tab' in theme.json fall back to Shopware's implicit
    // "default" tab, which (unlike every other tab) has no label of its own in theme.json -
    const tabLabel = tabName === 'default'
        ? (isGerman ? 'Allgemein' : 'General')
        : zenLabelWithoutSublabel(zenThemeJson.config?.tabs?.[tabName]?.label?.[labelLocale]);
    const blockLabel = zenLabelWithoutSublabel(zenThemeJson.config?.blocks?.[blockName]?.label?.[labelLocale]);
    const sectionLabel = zenLabelWithoutSublabel(zenThemeJson.config?.sections?.[sectionName]?.label?.[labelLocale]);

    const tabSlug = zenSlugify(tabLabel);
    const blockSlug = zenSlugify(blockLabel);
    const sectionSlug = zenSlugify(sectionLabel);

    if (!tabSlug || !blockSlug || !sectionSlug) {
        return null;
    }

    const localePrefix = isGerman ? '' : '/en';

    return `${zenDocBaseUrl}${localePrefix}/styling/${tabSlug}/${blockSlug}#${sectionSlug}`;
}
