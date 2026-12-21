import template from './zen-font-table.html.twig';
import './zen-font-table.scss';
import {
    FALLBACK_CUSTOM_FIELD,
    SYSTEM_CUSTOM_FIELD,
    fontFolderCriteria,
    loadFolderFontPreview,
    loadThemeFontPreview,
    loadThemeFonts,
} from '../../helper/zen-font.helper';

const { Component, Mixin } = Shopware;

/**
 * List of the fonts in the media folder "Fonts" and the fonts that come with the theme, which cannot be edited
 */
Component.register('zen-theme-horizon-font-table', {
    template,

    inject: ['repositoryFactory', 'acl'],

    mixins: [Mixin.getByName('notification')],

    emits: ['delete'],

    props: {
        reloadKey: {
            type: Number,
            required: false,
            default: 0,
        },
    },

    data() {
        return {
            folders: [],
            themeFonts: [],
            // preview font-family per row id
            previewFamilies: {},
            isLoading: false,
            sortDirection: 'ASC',
        };
    },

    computed: {
        fontColumns() {
            return [{
                property: 'name',
                label: 'zen-theme-horizon-font.list.columnName',
                primary: true,
            }, {
                property: 'preview',
                label: 'zen-theme-horizon-font.list.columnPreview',
                sortable: false,
            }, {
                property: 'files',
                label: 'zen-theme-horizon-font.list.columnFiles',
                sortable: false,
            }];
        },

        rows() {
            const rows = [
                ...this.folders.map((folder) => ({
                    id: folder.id,
                    name: folder.name,
                    folder,
                    fallback: folder.customFields?.[FALLBACK_CUSTOM_FIELD] ?? 'sans-serif',
                })),
                ...this.themeFonts.map((font) => ({
                    id: `theme-${font.slug}`,
                    name: font.name,
                    themeFont: font,
                    fallback: font.fallback,
                })),
            ];

            const direction = this.sortDirection === 'DESC' ? -1 : 1;

            return rows.sort((a, b) => direction * a.name.localeCompare(b.name));
        },
    },

    watch: {
        reloadKey() {
            this.getList();
        },
    },

    created() {
        this.getList();
    },

    methods: {
        async getList() {
            this.isLoading = true;

            try {
                const [folders, themeFonts] = await Promise.all([
                    this.repositoryFactory.create('media_folder').search(fontFolderCriteria(1, 500).addAssociation('media')),
                    loadThemeFonts(),
                ]);

                this.folders = [...folders];
                this.themeFonts = themeFonts;
                this.loadPreviews();
            } catch {
                this.createNotificationError({ message: this.$t('zen-theme-horizon-font.list.errorLoad') });
            } finally {
                this.isLoading = false;
            }
        },

        loadPreviews() {
            this.rows.forEach(async (row) => {
                const family = row.folder
                    ? await loadFolderFontPreview(row.folder)
                    : await loadThemeFontPreview(row.themeFont);

                this.previewFamilies = { ...this.previewFamilies, [row.id]: family };
            });
        },

        onSortColumn() {
            this.sortDirection = this.sortDirection === 'ASC' ? 'DESC' : 'ASC';
        },

        isSystemFont(row) {
            return !!row.folder?.customFields?.[SYSTEM_CUSTOM_FIELD];
        },

        getPreviewStyle(row) {
            const family = this.previewFamilies[row.id];

            return family ? { fontFamily: `'${family}', ${row.fallback}` } : {};
        },
    },
});
