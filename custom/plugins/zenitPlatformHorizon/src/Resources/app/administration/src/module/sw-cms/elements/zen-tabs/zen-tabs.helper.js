import { ensureBlockStructure, getSlotNames } from '../../components/zen-grid/zen-grid.helper';

export const MAX_TABS = 8;

export const NAV_SLOT = 'tabs';
export const CUSTOM_FIELD = 'zen_tabs';

export const DEFAULT_SETTINGS = {
    tabStyle: 'underline',
    tabAlign: 'flex-start',
    customClasses: null,
};

// matches the slots of the block registration
export const DEFAULT_STRUCTURE = {
    tabs: [
        {
            id: '6108e6cb',
            rows: [
                {
                    id: 'ff1f58bd',
                    columns: [
                        { id: '759afdd4', width: { mobile: 12, tablet: 12, desktop: 12 } },
                    ],
                },
            ],
        },
        {
            id: '484a6020',
            rows: [
                {
                    id: '88ea1a9a',
                    columns: [
                        { id: '825a238c', width: { mobile: 12, tablet: 12, desktop: 12 } },
                    ],
                },
            ],
        },
    ],
    settings: DEFAULT_SETTINGS,
};

export const DEFAULT_TAB_TEXTS = {
    '6108e6cb': { title: 'Lorem ipsum' },
    '484a6020': { title: 'Dolor sit amet' },
};

export function getRequiredSlotNames(tabs) {
    return (tabs || []).flatMap(tab => getSlotNames(tab.rows));
}

export function getStructureTabs(block) {
    const tabs = block?.customFields?.[CUSTOM_FIELD]?.tabs;

    return Array.isArray(tabs) ? tabs : DEFAULT_STRUCTURE.tabs;
}

export function ensureStructure(block) {
    if (!block) {
        return null;
    }

    const structure = ensureBlockStructure(block, CUSTOM_FIELD, 'tabs', DEFAULT_STRUCTURE);

    if (!structure.settings || typeof structure.settings !== 'object' || Array.isArray(structure.settings)) {
        structure.settings = { ...DEFAULT_SETTINGS };
    }

    return structure;
}

export function getStructureSettings(block) {
    return { ...DEFAULT_SETTINGS, ...(block?.customFields?.[CUSTOM_FIELD]?.settings || {}) };
}

export function getTabTexts(navElement, tab) {
    const texts = navElement?.config?.tabTexts?.value;

    return (texts && typeof texts === 'object' && texts[tab.id]) || { title: '' };
}
