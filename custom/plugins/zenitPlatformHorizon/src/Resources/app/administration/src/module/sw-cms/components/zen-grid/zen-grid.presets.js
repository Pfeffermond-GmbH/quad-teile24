function column(mobile, tablet, desktop) {
    return { width: { mobile, tablet, desktop } };
}

function columns(count, mobile, tablet, desktop) {
    return Array.from({ length: count }, () => column(mobile, tablet, desktop));
}

function nested(mobile, tablet, desktop, rows) {
    return { width: { mobile, tablet, desktop }, rows };
}

// a nested column with two elements below each other
function stacked(mobile, tablet, desktop) {
    return nested(mobile, tablet, desktop, [
        { columns: [column(12, 12, 12)] },
        { columns: [column(12, 12, 12)] },
    ]);
}

function grid(name, rowColumns) {
    return { name, label: `sw-cms.blocks.zenGrids.${name}.label`, rows: [{ columns: rowColumns }] };
}

function layout(name, rowColumns) {
    return { name, label: `sw-cms.blocks.zenLayouts.${name}.label`, rows: [{ columns: rowColumns }] };
}

const SPLIT_5_7 = [
    { columns: [column(12, 12, 12)] },
    { columns: [column(6, 6, 6), column(6, 6, 6)] },
];

const SPLIT_2_2 = [
    { columns: [column(6, 6, 6), column(6, 6, 6)] },
    { columns: [column(6, 6, 6), column(6, 6, 6)] },
];

/**
 * Structures of the fixed grid and layout blocks, without ids. The widths per tier follow the
 * defaults of the stage (zen-grid.helper.js), the layouts keep their own tablet widths.
 */
export default [
    grid('zen-grid-12', [column(12, 12, 12)]),
    grid('zen-grid-6-6', columns(2, 12, 6, 6)),
    grid('zen-grid-4-4-4', columns(3, 12, 4, 4)),
    grid('zen-grid-3-3-3-3', columns(4, 12, 6, 3)),
    grid('zen-grid-24-24-24-24-24', columns(5, 12, 6, 'items-5')),
    grid('zen-grid-2-2-2-2-2-2', columns(6, 12, 6, 2)),
    grid('zen-grid-9-3', [column(12, 9, 9), column(12, 3, 3)]),
    grid('zen-grid-3-9', [column(12, 3, 3), column(12, 9, 9)]),
    grid('zen-grid-8-4', [column(12, 8, 8), column(12, 4, 4)]),
    grid('zen-grid-4-8', [column(12, 4, 4), column(12, 8, 8)]),
    grid('zen-grid-7-5', [column(12, 7, 7), column(12, 5, 5)]),
    grid('zen-grid-5-7', [column(12, 5, 5), column(12, 7, 7)]),
    grid('zen-grid-6-3-3', [column(12, 6, 6), column(12, 3, 3), column(12, 3, 3)]),
    grid('zen-grid-3-3-6', [column(12, 3, 3), column(12, 3, 3), column(12, 6, 6)]),
    grid('zen-grid-3-6-3', [column(12, 3, 3), column(12, 6, 6), column(12, 3, 3)]),
    grid('zen-grid-2-8-2', [column(12, 2, 2), column(12, 8, 8), column(12, 2, 2)]),
    grid('zen-grid-6-6-el-2', [stacked(12, 6, 6), stacked(12, 6, 6)]),
    grid('zen-grid-4-4-4-el-2', [stacked(12, 4, 4), stacked(12, 4, 4), stacked(12, 4, 4)]),
    grid('zen-grid-3-3-3-3-el-2', Array.from({ length: 4 }, () => stacked(12, 6, 3))),
    grid('zen-grid-24-24-24-24-24-el-2', Array.from({ length: 5 }, () => stacked(12, 6, 'items-5'))),
    grid('zen-grid-2-2-2-2-2-2-el-2', Array.from({ length: 6 }, () => stacked(12, 6, 2))),
    layout('simple', [stacked(12, 6, 6), column(12, 6, 6)]),
    layout('simple-reversed', [column(12, 6, 6), stacked(12, 6, 6)]),
    layout('simple-4-8', [stacked(12, 4, 4), column(12, 8, 8)]),
    layout('simple-4-8-reversed', [column(12, 4, 4), stacked(12, 8, 8)]),
    layout('simple-8-4', [stacked(12, 8, 8), column(12, 4, 4)]),
    layout('simple-8-4-reversed', [column(12, 8, 8), stacked(12, 4, 4)]),
    layout('advanced-grid-5-7', [column(12, 5, 4), nested(12, 7, 8, SPLIT_5_7)]),
    layout('advanced-grid-5-7-reversed', [nested(12, 7, 8, SPLIT_5_7), column(12, 5, 4)]),
    layout('advanced-grid-6-6', [column(12, 6, 6), nested(12, 6, 6, SPLIT_2_2)]),
    layout('advanced-grid-6-6-reversed', [nested(12, 6, 6, SPLIT_2_2), column(12, 6, 6)]),
];
