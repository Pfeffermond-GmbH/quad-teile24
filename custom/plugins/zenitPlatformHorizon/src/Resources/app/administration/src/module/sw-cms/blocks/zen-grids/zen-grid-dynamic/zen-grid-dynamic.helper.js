import { ensureBlockStructure } from '../../../components/zen-grid/zen-grid.helper';

export const CUSTOM_FIELD = 'zen_grid';

// matches the slots of the block registration
export const DEFAULT_STRUCTURE = {
    rows: [
        {
            id: '5a133635',
            columns: [
                { id: '5c50cc09', width: { mobile: 12, tablet: 6, desktop: 6 } },
                { id: 'a91e74cd', width: { mobile: 12, tablet: 6, desktop: 6 } },
            ],
        },
    ],
};

export function getGridRows(block) {
    const rows = block?.customFields?.[CUSTOM_FIELD]?.rows;

    return Array.isArray(rows) ? rows : DEFAULT_STRUCTURE.rows;
}

export function ensureGridStructure(block) {
    return ensureBlockStructure(block, CUSTOM_FIELD, 'rows', DEFAULT_STRUCTURE);
}
