const { Component } = Shopware;
const apiServiceFactory = Shopware.Application.getContainer('factory').apiService;
const registry = Component.getComponentRegistry();

const structuredFieldsCache = new Map();

// strips technical "[!] "/"[≡] " markers theme.json uses to flag fields - noise in search results
function stripLabelPrefix(label) {
    return label ? label.replace(/^\[[^\]]*\]\s*/, '') : label;
}

// counts how often each section title occurs across the whole theme - titles like
// "Grundeinstellungen" repeat in nearly every block and are too generic to be a useful match
// target on their own, while a one-off title like "Varianten-Auswahl" is genuinely identifying
function countSectionLabels(tabs) {
    const counts = new Map();

    Object.values(tabs).forEach((tab) => {
        Object.values(tab.blocks || {}).forEach((block) => {
            Object.values(block.sections || {}).forEach((section) => {
                if (!section.label) {
                    return;
                }

                const sectionLabel = stripLabelPrefix(section.label);
                counts.set(sectionLabel, (counts.get(sectionLabel) || 0) + 1);
            });
        });
    });

    return counts;
}

function flattenStructuredFields(themeId, structuredFields) {
    const records = [];
    const tabs = structuredFields?.tabs || {};
    const sectionLabelCounts = countSectionLabels(tabs);

    Object.entries(tabs).forEach(([tabName, tab]) => {
        // fields without an explicit "tab" land in an untranslated fallback tab - omit it instead
        const tabLabel = stripLabelPrefix(tab.label) || null;

        Object.entries(tab.blocks || {}).forEach(([blockName, block]) => {
            const blockLabel = stripLabelPrefix(block.label) || blockName;

            // card title (block.label) is also a match target, so e.g. "Header" finds the card itself
            if (block.label) {
                records.push({
                    id: `${themeId}-${tabName}-${blockName}-card`,
                    label: blockLabel,
                    themeId,
                    tabName,
                    tabLabel,
                    blockName,
                    blockLabel,
                    sectionName: null,
                    sectionLabel: null,
                    fieldName: null,
                });
            }

            Object.entries(block.sections || {}).forEach(([sectionName, section]) => {
                const sectionLabel = stripLabelPrefix(section.label) || sectionName;

                // section title is only its own match target if it's unique across the theme -
                // otherwise (e.g. "Grundeinstellungen") it only serves as breadcrumb context below
                if (section.label && sectionLabelCounts.get(sectionLabel) === 1) {
                    records.push({
                        id: `${themeId}-${tabName}-${blockName}-${sectionName}-section`,
                        label: sectionLabel,
                        themeId,
                        tabName,
                        tabLabel,
                        blockName,
                        blockLabel,
                        sectionName,
                        sectionLabel,
                        fieldName: null,
                    });
                }

                Object.entries(section.fields || {}).forEach(([fieldName, field]) => {
                    if (!field || !field.label) {
                        return;
                    }

                    records.push({
                        id: `${themeId}-${tabName}-${fieldName}`,
                        label: stripLabelPrefix(field.label),
                        themeId,
                        tabName,
                        tabLabel,
                        blockName,
                        blockLabel,
                        sectionName,
                        sectionLabel,
                        fieldName,
                    });
                });
            });
        });
    });

    return records;
}

function getStructuredFieldsForTheme(themeId) {
    if (structuredFieldsCache.has(themeId)) {
        return Promise.resolve(structuredFieldsCache.get(themeId));
    }

    return Shopware.Service('themeService').getStructuredFields(themeId).then((structuredFields) => {
        const records = flattenStructuredFields(themeId, structuredFields);
        structuredFieldsCache.set(themeId, records);

        return records;
    }).catch(() => {
        // a broken/incomplete theme config must not break the search
        structuredFieldsCache.set(themeId, []);

        return [];
    });
}

function getScopedThemeId() {
    // set by sw-theme-manager-detail while open - this search type only ever runs there
    return Shopware.Service('searchTypeService').getTypeByName('theme_config')?.themeId || null;
}

function getList(params = {}) {
    const term = (params.term || '').trim();
    const themeId = getScopedThemeId();

    if (term.length < 2 || !themeId) {
        return Promise.resolve({ meta: { total: 0 }, data: [] });
    }

    return getStructuredFieldsForTheme(themeId).then((records) => {
        const lowerTerm = term.toLowerCase();
        const limit = params.limit || 25;

        // fieldName is the raw theme.json key, which is also the SCSS variable name
        const matches = records
            .map((record) => {
                const labelMatch = record.label.toLowerCase().includes(lowerTerm);
                const variableMatch = !labelMatch
                    && !!record.fieldName
                    && record.fieldName.toLowerCase().includes(lowerTerm);

                return { record, labelMatch, variableMatch };
            })
            .filter(({ labelMatch, variableMatch }) => labelMatch || variableMatch);

        // rank: label starts-with > label contains > variable-name-only match, then alphabetical
        const rank = ({ record, labelMatch }) => {
            if (!labelMatch) {
                return 2;
            }

            return record.label.toLowerCase().startsWith(lowerTerm) ? 0 : 1;
        };

        matches.sort((a, b) => {
            const rankDiff = rank(a) - rank(b);

            if (rankDiff !== 0) {
                return rankDiff;
            }

            return a.record.label.toLowerCase().localeCompare(b.record.label.toLowerCase());
        });

        // only surface the variable name on the result when it's the reason the field matched -
        // if the label already matched, showing it too would be noise
        const data = matches.slice(0, limit).map(({ record, variableMatch }) => ({
            ...record,
            matchedVariable: variableMatch,
        }));

        return {
            meta: { total: matches.length },
            data,
        };
    });
}

// prevent registering this multiple times if multiple zenit themes are installed
if (!registry.has('zen-theme-config-search-api-override')) {
    Component.register('zen-theme-config-search-api-override', {});

    // registers the plain getList() object the entityService-based search type expects - no real API behind it
    apiServiceFactory.register('zenThemeConfigSearchApiService', { getList });
}
