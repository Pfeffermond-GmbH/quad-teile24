export const MAX_ROWS = 6;

export const MAX_COLUMNS = 6;

export const PLACEHOLDER_TYPE = 'zen-grid-placeholder';

// more equal columns are placed two per line on tablets
const MAX_TABLET_COLUMNS = 3;

// minimum width of a column as number of 12 of the block, so every column stays usable
const MIN_BLOCK_WIDTHS = {
    mobile: 3,
    tablet: 1,
    desktop: 1,
};

export const TIERS = ['mobile', 'tablet', 'desktop'];

// tiers of the cms editor device views, see views/storefront/component/zen-grid-rows.html.twig
const DEVICE_TIERS = {
    mobile: 'mobile',
    'tablet-landscape': 'tablet',
    desktop: 'desktop',
};

const LAYOUT_EDITOR_ROUTES = ['sw.cms.detail', 'sw.cms.create'];

// the end of the id, the start of an uuidv7 is a timestamp and repeats within about a minute
export function createShortId() {
    return Shopware.Utils.createId().slice(-8);
}

export function isSystemDefaultLanguage() {
    return Shopware.Store.get('context').isSystemDefaultLanguage;
}

export function isLayoutEditor(route) {
    return LAYOUT_EDITOR_ROUTES.includes(route?.name);
}

export function getDeviceTier(deviceView) {
    return DEVICE_TIERS[deviceView] || 'desktop';
}

function isValidWidth(width) {
    if (typeof width === 'string') {
        return /^items-([1-9]|1[0-2])$/.test(width);
    }

    return Number.isInteger(width) && width >= 1 && width <= 12;
}

/**
 * Width of a column in a tier as number of 12, "items-5" is 2.4.
 */
export function getWidth(column, tier) {
    const width = column?.width?.[tier];

    if (!isValidWidth(width)) {
        return 12;
    }

    return typeof width === 'string' ? 12 / parseInt(width.replace('items-', ''), 10) : width;
}

/**
 * Minimum width of a column in a tier as number of 12 of its row. The row of a nested column is as
 * wide as the nested column, so its columns need more of it to keep the minimum of the block.
 */
export function getMinWidth(tier, parentColumn = null) {
    const parentWidth = parentColumn ? getWidth(parentColumn, tier) : 12;

    return Math.min(12, Math.ceil((MIN_BLOCK_WIDTHS[tier] * 12) / parentWidth - 0.001));
}

export function getMaxColumnsPerLine(tier, parentColumn = null) {
    return Math.floor(12 / getMinWidth(tier, parentColumn));
}

// the column id is unique within the block, so it is the slot name
export function getSlotName(column) {
    return column.id;
}

/**
 * A nested column has rows instead of an element, its slots are the ones of its columns.
 */
export function isNestedColumn(column) {
    return Array.isArray(column?.rows);
}

export function getSlotNames(rows) {
    return (rows || []).flatMap((row) => {
        return row.columns.flatMap(column => (isNestedColumn(column) ? getSlotNames(column.rows) : [getSlotName(column)]));
    });
}

/**
 * Offset of a column in a tier as number of 12, the space left of it. Only a column at the start of
 * a line has one.
 */
export function getOffset(column, tier) {
    const offset = column?.offset?.[tier];

    return Number.isInteger(offset) && offset > 0 && offset < 12 ? offset : 0;
}

/**
 * The offset needs a number as width, an equal width like "items-5" has none.
 */
export function canSetOffset(column, tier) {
    return typeof column?.width?.[tier] !== 'string';
}

/**
 * Indexes of the columns per visual line of a row, the columns wrap with their offsets like in the
 * storefront.
 */
export function getLines(row, tier) {
    const lines = [];
    let sum = 0;

    row.columns.forEach((column, index) => {
        const width = getOffset(column, tier) + getWidth(column, tier);

        if (!lines.length || sum + width > 12.001) {
            lines.push([]);
            sum = 0;
        }

        lines[lines.length - 1].push(index);
        sum += width;
    });

    return lines;
}

export function isLineStart(row, index, tier) {
    return getLines(row, tier).some(line => line[0] === index);
}

/**
 * Sets the offset of a column in a tier. The column keeps its right border and at least "min".
 */
export function setOffset(row, index, tier, offset, min = 1) {
    const column = row.columns[index];
    const total = getOffset(column, tier) + Math.round(getWidth(column, tier));
    const nextOffset = Math.min(total - min, Math.max(0, offset));

    column.offset = { ...column.offset, [tier]: nextOffset };
    column.width = { ...column.width, [tier]: total - nextOffset };
}

function removeOffset(column, tier) {
    if (!column.offset) {
        return;
    }

    const offset = { ...column.offset };

    delete offset[tier];

    if (Object.values(offset).some(value => value > 0)) {
        column.offset = offset;
    } else {
        delete column.offset;
    }
}

/**
 * Removes the offsets of equal columns and of columns within a line, and fits the others next to
 * their column.
 */
function normalizeOffsets(row) {
    TIERS.forEach((tier) => {
        const equal = !!getColumnsPerLine(row, tier);

        // without an offset, a later column can move up into a line, so the check repeats
        for (let pass = 0; pass < row.columns.length; pass += 1) {
            const starts = getLines(row, tier).map(line => line[0]);
            const invalid = row.columns.filter((column, index) => {
                return getOffset(column, tier) && (equal || !canSetOffset(column, tier) || !starts.includes(index));
            });

            invalid.forEach(column => removeOffset(column, tier));

            if (!invalid.length) {
                break;
            }
        }

        row.columns.forEach((column) => {
            const offset = Math.min(getOffset(column, tier), 12 - Math.round(getWidth(column, tier)));

            if (offset > 0) {
                column.offset = { ...column.offset, [tier]: offset };
            } else {
                removeOffset(column, tier);
            }
        });
    });
}

function getEqualWidth(count) {
    return 12 % count === 0 ? 12 / count : `items-${count}`;
}

/**
 * Number of columns per line if all columns of the tier have the same width, otherwise null.
 */
export function getColumnsPerLine(row, tier) {
    const widths = row.columns.map(column => column.width?.[tier]);

    if (!widths.every(width => width === widths[0])) {
        return null;
    }

    const count = Math.round(12 / getWidth(row.columns[0], tier));

    return getEqualWidth(count) === widths[0] ? count : null;
}

export function setColumnsPerLine(row, tier, count) {
    const width = getEqualWidth(count);

    row.columns.forEach((column) => {
        column.width = { ...column.width, [tier]: width };
    });
}

function isSingleLine(row, tier) {
    return getLines(row, tier).length === 1;
}

/**
 * Width of a new column in a tier: the equal width if the columns are equal, the free space of the
 * line or half of the widest column. Without room for the minimum width, the new column starts a
 * new line. Returns the width and the changed widths of the other columns.
 */
function getInsertWidths(row, tier, index, min) {
    const widths = row.columns.map(column => column.width?.[tier]);
    const perLine = getColumnsPerLine(row, tier);

    if (tier === 'mobile') {
        return { width: perLine ? widths[0] : 12, widths };
    }

    if (perLine === row.columns.length) {
        const count = Math.min(
            tier === 'tablet' && perLine + 1 > MAX_TABLET_COLUMNS ? 2 : perLine + 1,
            Math.floor(12 / min),
        );
        const width = getEqualWidth(count);

        return { width, widths: widths.map(() => width) };
    }

    if (perLine) {
        return { width: widths[0], widths };
    }

    const numbers = row.columns.map(column => Math.round(getWidth(column, tier)));
    const offsets = row.columns.reduce((sum, column) => sum + getOffset(column, tier), 0);
    const free = 12 - offsets - numbers.reduce((sum, width) => sum + width, 0);

    if (free >= min && isSingleLine(row, tier)) {
        return { width: free, widths: numbers };
    }

    const neighbour = index === 0 ? 0 : row.columns.length - 1;
    const widest = numbers[neighbour] >= 2 ? neighbour : numbers.indexOf(Math.max(...numbers));
    const half = Math.floor(numbers[widest] / 2);

    if (half >= min && numbers[widest] - half >= min) {
        numbers[widest] -= half;

        return { width: half, widths: numbers };
    }

    return { width: Math.max(min, numbers[neighbour]), widths: numbers };
}

export function canAddColumn(row) {
    return row.columns.length < MAX_COLUMNS;
}

export function addColumn(row, side, parentColumn = null) {
    const index = side === 'start' ? 0 : row.columns.length;
    const column = { id: createShortId(), width: {} };

    TIERS.forEach((tier) => {
        const { width, widths } = getInsertWidths(row, tier, index, getMinWidth(tier, parentColumn));

        row.columns.forEach((item, position) => {
            item.width = { ...item.width, [tier]: widths[position] };
        });
        column.width[tier] = width;
    });

    row.columns.splice(index, 0, column);
}

export function removeColumn(row, index) {
    TIERS.forEach((tier) => {
        const perLine = getColumnsPerLine(row, tier);
        const singleLine = isSingleLine(row, tier);
        const neighbour = index === 0 ? 1 : index - 1;
        const freed = Math.round(getWidth(row.columns[index], tier));

        if (perLine === row.columns.length) {
            const width = getEqualWidth(perLine - 1);

            row.columns.forEach((column) => {
                column.width = { ...column.width, [tier]: width };
            });
        } else if (!perLine && singleLine) {
            const column = row.columns[neighbour];

            column.width = {
                ...column.width,
                [tier]: Math.min(12, Math.round(getWidth(column, tier)) + freed),
            };
        }
    });

    row.columns.splice(index, 1);
}

export function canAddRow(rows) {
    return rows.length < MAX_ROWS;
}

export function createRow() {
    return {
        id: createShortId(),
        columns: [{ id: createShortId(), width: { mobile: 12, tablet: 12, desktop: 12 } }],
    };
}

/**
 * Turns a column into a nested column with two rows. The column keeps its slot in the first row,
 * the nested column gets a new id and the width of the column. Returns the id of the nested column.
 */
export function splitColumn(row, index) {
    const column = row.columns[index];
    const id = createShortId();

    row.columns.splice(index, 1, {
        id,
        width: { ...column.width },
        ...(column.offset ? { offset: { ...column.offset } } : {}),
        rows: [
            { id: createShortId(), columns: [{ id: column.id, width: { mobile: 12, tablet: 12, desktop: 12 } }] },
            createRow(),
        ],
    });

    return id;
}

/**
 * Rows of a preset with new ids. Its columns take over the given slot names in order, so the
 * elements of the current structure keep their order.
 */
export function createPresetRows(presetRows, slotNames) {
    const names = [...slotNames];

    const createRows = rows => rows.map(row => ({
        id: createShortId(),
        columns: row.columns.map((column) => {
            if (isNestedColumn(column)) {
                return { id: createShortId(), width: { ...column.width }, rows: createRows(column.rows) };
            }

            return { id: names.shift() || createShortId(), width: { ...column.width } };
        }),
    }));

    return createRows(presetRows);
}

/**
 * A nested column with a single column left becomes that column again, with the width of the
 * nested column.
 */
export function unwrapNestedColumn(row, index) {
    const column = row.columns[index];
    const inner = column.rows[0]?.columns[0];

    if (column.rows.length !== 1 || column.rows[0].columns.length !== 1 || isNestedColumn(inner)) {
        return;
    }

    row.columns.splice(index, 1, {
        id: inner.id,
        width: { ...column.width },
        ...(column.offset ? { offset: { ...column.offset } } : {}),
    });
}

/**
 * Sets the width of a column in a tier, at least "min". With "pair", the next column gets the
 * difference, so the border between both moves.
 */
export function resizeColumn(row, index, tier, width, pair = false, min = 1) {
    const column = row.columns[index];
    const next = row.columns[index + 1];

    if (!pair) {
        column.width = { ...column.width, [tier]: Math.min(12, Math.max(min, width)) };

        return;
    }

    const total = Math.round(getWidth(column, tier) + getWidth(next, tier));
    const nextWidth = Math.min(total - min, Math.max(min, width));

    column.width = { ...column.width, [tier]: nextWidth };
    next.width = { ...next.width, [tier]: total - nextWidth };
}

/**
 * Raises the widths below the minimum: of rows saved before the minimum, and of the columns of a
 * nested column that got narrower. Equal columns stay equal, with fewer per line. Fits the offsets.
 */
export function enforceMinWidths(rows, parentColumn = null) {
    rows.forEach((row) => {
        TIERS.forEach((tier) => {
            const min = getMinWidth(tier, parentColumn);

            if (row.columns.every(column => getWidth(column, tier) > min - 0.001)) {
                return;
            }

            if (getColumnsPerLine(row, tier)) {
                setColumnsPerLine(row, tier, Math.min(Math.floor(12 / min), row.columns.length));

                return;
            }

            row.columns.forEach((column) => {
                if (getWidth(column, tier) < min - 0.001) {
                    column.width = { ...column.width, [tier]: min };
                }
            });
        });

        normalizeOffsets(row);

        row.columns.filter(isNestedColumn).forEach(column => enforceMinWidths(column.rows, column));
    });

    return rows;
}

/**
 * The border of a column moves with its right neighbour if both are in the same full line.
 */
export function isPairResize(row, index, tier) {
    const line = getLines(row, tier).find(item => item.includes(index));
    const sum = line.reduce((total, position) => {
        return total + getOffset(row.columns[position], tier) + getWidth(row.columns[position], tier);
    }, 0);

    return line[line.length - 1] !== index && Math.abs(sum - 12) < 0.001;
}

/**
 * The structure of a block in "customFields[field]", a copy of "defaultStructure" if its list "key"
 * (rows, tabs) is missing.
 */
export function ensureBlockStructure(block, field, key, defaultStructure) {
    if (!block.customFields || Array.isArray(block.customFields)) {
        block.customFields = {};
    }

    if (!Array.isArray(block.customFields[field]?.[key])) {
        block.customFields[field] = Shopware.Utils.object.cloneDeep(defaultStructure);
    }

    return block.customFields[field];
}

// the gap of the horizon block settings (sw-cms-block-layout-config)
export function getBlockGap(block) {
    return block?.customFields?.zen_cms_block_config?.grid?.gap ?? null;
}

export function findBlock(blockId) {
    const page = Shopware.Store.get('cmsPage').currentPage;

    for (const section of Array.from(page?.sections || [])) {
        const block = Array.from(section.blocks || []).find(item => item.id === blockId);

        if (block) {
            return block;
        }
    }

    return null;
}
