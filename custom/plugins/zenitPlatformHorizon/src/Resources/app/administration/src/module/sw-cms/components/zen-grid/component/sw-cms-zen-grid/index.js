import template from './sw-cms-zen-grid.html.twig';
import './sw-cms-zen-grid.scss';

import {
    addColumn,
    canAddColumn,
    canAddRow,
    canSetOffset,
    createRow,
    enforceMinWidths,
    getColumnsPerLine,
    getDeviceTier,
    getMaxColumnsPerLine,
    getMinWidth,
    getOffset,
    getSlotName,
    getWidth,
    isNestedColumn,
    isLineStart,
    isPairResize,
    removeColumn,
    resizeColumn,
    setColumnsPerLine,
    setOffset,
    splitColumn,
    unwrapNestedColumn,
} from '../../zen-grid.helper';

const { Component } = Shopware;

/**
 * Rows and columns of zen-grid-dynamic and zen-tabs, edited on the stage, the widths per tier of
 * the current device view. Every change is emitted as "change" with the new rows, the parent writes
 * them and adjusts the slots. The elements are rendered by the "column" slot with its "slotName".
 *
 * With "schematic", the columns show their number and element instead of the element itself, so the
 * controls of the slots never overlap the ones of the stage.
 */
Component.register('sw-cms-zen-grid', {
    template,

    emits: ['change', 'leave'],

    props: {
        rows: {
            type: Array,
            required: true,
        },

        editable: {
            type: Boolean,
            required: false,
            default: false,
        },

        // the rows of a nested column, they can not be nested again
        nested: {
            type: Boolean,
            required: false,
            default: false,
        },

        // the nested column of the rows, its widths are the base of their minimum widths
        parentColumn: {
            type: Object,
            required: false,
            default: null,
        },

        gap: {
            type: String,
            required: false,
            default: null,
        },

        schematic: {
            type: Boolean,
            required: false,
            default: false,
        },

        // { [slotName]: { number, label } } of the schematic columns
        slotInfo: {
            type: Object,
            required: false,
            default: () => ({}),
        },
    },

    data() {
        return {
            zenResize: null,

            // the nested column whose rows are edited, only one level is editable at a time
            zenActiveNestedId: null,
        };
    },

    computed: {
        activeNestedId() {
            const exists = this.rows.some(row => row.columns.some((column) => {
                return column.id === this.zenActiveNestedId && isNestedColumn(column);
            }));

            return exists ? this.zenActiveNestedId : null;
        },

        // the controls of this level, hidden while the rows of a nested column are edited
        canEdit() {
            return this.editable && !this.activeNestedId;
        },

        tier() {
            return getDeviceTier(Shopware.Store.get('cmsPage').currentCmsDeviceView);
        },

        deviceLabel() {
            return this.$t(`sw-cms.zenGrid.devices.${this.tier}`);
        },

        deviceIcon() {
            return `regular-${this.tier}`;
        },

        canAddRow() {
            return canAddRow(this.rows);
        },

        minWidth() {
            return getMinWidth(this.tier, this.parentColumn);
        },

        // the schematic has its own small gap, it only shows the structure
        gapStyle() {
            return this.gap && !this.schematic ? { '--zen-grid-gap': this.gap } : null;
        },
    },

    watch: {
        editable(value) {
            if (!value) {
                this.zenActiveNestedId = null;
            }
        },
    },

    methods: {
        isActiveNested(column) {
            return !!this.activeNestedId && this.activeNestedId === column.id;
        },

        /**
         * The clicked or focused column decides the editable level: a nested column activates its
         * rows, any other column the outer rows. The controls of the column itself (drag handle,
         * buttons) keep the level.
         */
        onFocusColumn(event, column) {
            if (this.nested || !this.editable) {
                return;
            }

            const control = event.target.closest('.sw-cms-zen-grid__action, .sw-cms-zen-grid__handle');

            if (control && control.closest('.sw-cms-zen-grid__column') === event.currentTarget) {
                return;
            }

            this.zenActiveNestedId = isNestedColumn(column) ? column.id : null;
        },

        onLeaveNested() {
            this.zenActiveNestedId = null;
        },

        getColumnStyle(column) {
            const basis = `calc((100% + var(--zen-grid-gap)) * ${getWidth(column, this.tier) / 12} - var(--zen-grid-gap))`;
            const offset = getOffset(column, this.tier);

            return {
                flexBasis: basis,
                maxWidth: basis,
                marginLeft: offset ? `calc((100% + var(--zen-grid-gap)) * ${offset / 12})` : null,
            };
        },

        getOffset(column) {
            return getOffset(column, this.tier);
        },

        // at the start of every line, the columns within a line have no offset
        hasOffsetHandle(row, columnIndex) {
            return isLineStart(row, columnIndex, this.tier) && canSetOffset(row.columns[columnIndex], this.tier);
        },

        getRoundedWidth(column) {
            return Math.round(getWidth(column, this.tier));
        },

        getWidthLabel(column) {
            const width = column.width?.[this.tier];

            return typeof width === 'string' && width.startsWith('items-')
                ? `1/${width.replace('items-', '')}`
                : `${this.getRoundedWidth(column)}/12`;
        },

        getSlotName(column) {
            return getSlotName(column);
        },

        getSlotInfo(column) {
            return this.slotInfo[getSlotName(column)] || {};
        },

        isNestedColumn(column) {
            return isNestedColumn(column);
        },

        canSplitColumn(column) {
            return !this.nested && !isNestedColumn(column);
        },

        getColumnsPerLine(row) {
            return getColumnsPerLine(row, this.tier);
        },

        // the counts of columns per line that keep the minimum width
        getPerLineCounts(row) {
            const max = Math.min(row.columns.length, getMaxColumnsPerLine(this.tier, this.parentColumn));

            return Array.from({ length: max }, (item, index) => index + 1);
        },

        canAddColumn(row) {
            return canAddColumn(row);
        },

        isResizing(rowIndex, columnIndex, offset = false) {
            return this.zenResize?.rowIndex === rowIndex
                && this.zenResize?.columnIndex === columnIndex
                && !!this.zenResize?.offset === offset;
        },

        cloneRows() {
            return Shopware.Utils.object.cloneDeep(this.rows);
        },

        changeStructure(change) {
            const rows = this.cloneRows();

            change(rows);
            this.$emit('change', enforceMinWidths(rows, this.parentColumn));
        },

        onAddRow(index) {
            this.changeStructure(rows => rows.splice(index, 0, createRow()));
        },

        onRemoveRow(index) {
            this.changeStructure(rows => rows.splice(index, 1));
        },

        onAddColumn(rowIndex, side) {
            this.changeStructure(rows => addColumn(rows[rowIndex], side, this.parentColumn));
        },

        onRemoveColumn(rowIndex, columnIndex) {
            this.changeStructure(rows => removeColumn(rows[rowIndex], columnIndex));
        },

        onSplitColumn(rowIndex, columnIndex) {
            this.changeStructure((rows) => {
                this.zenActiveNestedId = splitColumn(rows[rowIndex], columnIndex);
            });
        },

        onChangeNestedRows(rowIndex, columnIndex, nestedRows) {
            this.changeStructure((rows) => {
                rows[rowIndex].columns[columnIndex].rows = nestedRows;
                unwrapNestedColumn(rows[rowIndex], columnIndex);
            });
        },

        onSetColumnsPerLine(rowIndex, count) {
            this.changeStructure(rows => setColumnsPerLine(rows[rowIndex], this.tier, count));
        },

        setColumnWidth(rows, rowIndex, columnIndex, width, pair) {
            resizeColumn(rows[rowIndex], columnIndex, this.tier, width, pair, this.minWidth);
            this.$emit('change', enforceMinWidths(rows, this.parentColumn));
        },

        setColumnOffset(rows, rowIndex, columnIndex, offset) {
            setOffset(rows[rowIndex], columnIndex, this.tier, offset, this.minWidth);
            this.$emit('change', enforceMinWidths(rows, this.parentColumn));
        },

        // with "offset", the handle left of the column moves its left border and sets its offset
        onResizeStart(event, rowIndex, columnIndex, offset = false) {
            if (event.button !== 0) {
                return;
            }

            const rowElement = event.currentTarget.closest('.sw-cms-zen-grid__row');
            const gap = parseFloat(window.getComputedStyle(rowElement).columnGap) || 0;
            const row = this.rows[rowIndex];

            event.preventDefault();
            event.currentTarget.setPointerCapture(event.pointerId);

            this.zenResize = {
                rowIndex,
                columnIndex,
                startX: event.clientX,
                unit: (rowElement.clientWidth + gap) / 12,
                startRows: this.cloneRows(),
                startValue: offset
                    ? getOffset(row.columns[columnIndex], this.tier)
                    : Math.round(getWidth(row.columns[columnIndex], this.tier)),
                pair: !offset && isPairResize(row, columnIndex, this.tier),
                offset,
                value: null,
            };
        },

        onResizeMove(event) {
            const resize = this.zenResize;

            if (!resize) {
                return;
            }

            const value = resize.startValue + Math.round((event.clientX - resize.startX) / resize.unit);

            if (value === resize.value) {
                return;
            }

            resize.value = value;

            if (resize.offset) {
                this.setColumnOffset(
                    Shopware.Utils.object.cloneDeep(resize.startRows),
                    resize.rowIndex,
                    resize.columnIndex,
                    value,
                );

                return;
            }

            this.setColumnWidth(
                Shopware.Utils.object.cloneDeep(resize.startRows),
                resize.rowIndex,
                resize.columnIndex,
                value,
                resize.pair,
            );
        },

        onResizeEnd(event) {
            if (this.zenResize && event.currentTarget.hasPointerCapture(event.pointerId)) {
                event.currentTarget.releasePointerCapture(event.pointerId);
            }

            this.zenResize = null;
        },

        onResizeKey(rowIndex, columnIndex, offset) {
            const row = this.rows[rowIndex];
            const width = Math.round(getWidth(row.columns[columnIndex], this.tier)) + offset;

            this.setColumnWidth(this.cloneRows(), rowIndex, columnIndex, width, isPairResize(row, columnIndex, this.tier));
        },

        onOffsetKey(rowIndex, columnIndex, offset) {
            const column = this.rows[rowIndex].columns[columnIndex];

            this.setColumnOffset(this.cloneRows(), rowIndex, columnIndex, getOffset(column, this.tier) + offset);
        },
    },
});
