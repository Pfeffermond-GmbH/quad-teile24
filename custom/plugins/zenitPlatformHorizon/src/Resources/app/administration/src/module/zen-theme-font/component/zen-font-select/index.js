import template from './zen-font-select.html.twig';
import './zen-font-select.scss';
import {
    fontFolderCriteria,
    loadFolderFontPreview,
    loadThemeFontPreview,
    loadThemeFonts,
    themeFontName,
} from '../../helper/zen-font.helper';

const { Component } = Shopware;
const { Criteria } = Shopware.Data;

// the value of the former custom font fields, only offered while it is selected
const CUSTOM_VALUE = 'custom';

/**
 * Font select of the theme configuration: the fonts of the font management (value is the id of the font folder)
 * and the fonts of the theme (options of the theme config field), each option is shown in its font
 */
Component.register('zen-theme-horizon-font-select', {
    template,

    inject: ['repositoryFactory', 'themeService'],

    inheritAttrs: false,

    props: {
        value: {
            type: String,
            required: false,
            default: null,
        },

        options: {
            type: Array,
            required: false,
            default: () => [],
        },

        // theme config field with the font-family of a self-embedded font, read from the theme being edited
        cssField: {
            type: String,
            required: false,
            default: null,
        },

        // font-family of a self-embedded font, if the caller already knows it
        customFontFamily: {
            type: String,
            required: false,
            default: undefined,
        },
    },

    emits: ['update:value'],

    data() {
        return {
            fonts: [],
            isLoading: false,
            loadedCustomFontFamily: null,
            // preview font-family per option value
            previewFamilies: {},
            previewsLoaded: false,
        };
    },

    computed: {
        groupedOptions() {
            const themeOptions = this.options
                .filter((option) => option.value !== CUSTOM_VALUE)
                .map((option) => ({ value: option.value, label: themeFontName(option.value) || this.translateLabel(option.label) }));

            // only offered while it is selected, a font of the theme configuration of version 5.10 and earlier
            const customOption = this.options.find((option) => option.value === CUSTOM_VALUE);
            const customOptions = customOption && this.value === CUSTOM_VALUE
                ? [
                    this.groupOption('custom'),
                    { value: CUSTOM_VALUE, label: this.selfEmbeddedFontFamily || this.translateLabel(customOption.label) },
                ]
                : [];

            const emptyOption = !this.isLoading && !this.fonts.length
                ? [{ value: 'zen-font-empty', label: this.$t('zen-theme-horizon-font.select.textEmpty'), disabled: true }]
                : [];

            return [
                this.groupOption('management'),
                ...this.fonts.map((font) => ({ value: font.id, label: font.name })),
                ...emptyOption,
                this.groupOption('theme'),
                ...themeOptions,
                ...customOptions,
            ];
        },

        selfEmbeddedFontFamily() {
            return this.customFontFamily !== undefined ? this.customFontFamily : this.loadedCustomFontFamily;
        },
    },

    watch: {
        value: {
            immediate: true,
            handler(value) {
                if (value === CUSTOM_VALUE && this.customFontFamily === undefined && !this.loadedCustomFontFamily) {
                    this.loadCustomFontFamily();
                }

                this.loadPreview(value);
            },
        },

        selfEmbeddedFontFamily() {
            const previewFamilies = { ...this.previewFamilies };
            delete previewFamilies[CUSTOM_VALUE];
            this.previewFamilies = previewFamilies;
            this.loadPreview(this.value === CUSTOM_VALUE ? CUSTOM_VALUE : null);
        },
    },

    created() {
        this.loadFonts();
    },

    methods: {
        onUpdateValue(value) {
            this.$emit('update:value', value ?? null);
        },

        selectionLabel(item, label) {
            return item?.value === CUSTOM_VALUE && this.selfEmbeddedFontFamily
                ? this.$t('zen-theme-horizon-font.select.selfEmbedded', { fontFamily: this.selfEmbeddedFontFamily })
                : label;
        },

        // the previews of all options are only loaded when the list is opened for the first time
        onOpenChange(isOpen) {
            if (!isOpen || this.previewsLoaded) {
                return;
            }

            this.previewsLoaded = true;
            this.groupedOptions.forEach((option) => this.loadPreview(option.value));
        },

        async loadFonts() {
            this.isLoading = true;

            try {
                const criteria = fontFolderCriteria(1, 500)
                    .addSorting(Criteria.sort('name', 'ASC'))
                    .addAssociation('media');

                this.fonts = await this.repositoryFactory.create('media_folder').search(criteria);
                this.loadPreview(this.value);
            } finally {
                this.isLoading = false;
            }
        },

        async loadPreview(value) {
            if (!value || this.previewFamilies[value] !== undefined) {
                return;
            }

            let family = null;
            const folder = this.fonts.find((font) => font.id === value);

            if (folder) {
                family = await loadFolderFontPreview(folder);
            } else if (value === CUSTOM_VALUE) {
                family = this.selfEmbeddedFontFamily ? themeFontName(this.selfEmbeddedFontFamily) : null;
            } else if (this.options.some((option) => option.value === value)) {
                const themeFont = (await loadThemeFonts()).find((font) => font.value === value);
                family = themeFont ? await loadThemeFontPreview(themeFont) : null;
            } else {
                return;
            }

            this.previewFamilies = { ...this.previewFamilies, [value]: family };
        },

        previewStyle(item) {
            const family = this.previewFamilies[item?.value];

            return family ? { fontFamily: `'${family}', sans-serif` } : {};
        },

        async loadCustomFontFamily() {
            const themeId = this.$route?.params?.id;

            if (!this.cssField || !themeId) {
                return;
            }

            try {
                const config = await this.themeService.getConfiguration(themeId);
                const fontFamily = config.fields?.[this.cssField]?.value;

                this.loadedCustomFontFamily = typeof fontFamily === 'string' && fontFamily.trim() ? fontFamily.trim() : null;
            } catch {
                // the option keeps its label from the theme config
            }
        },

        groupOption(group) {
            return {
                value: `zen-font-group-${group}`,
                label: this.$t(`zen-theme-horizon-font.select.group.${group}`),
                disabled: true,
            };
        },

        // option labels of the theme.json are not translated for custom components
        translateLabel(label) {
            if (!label || typeof label !== 'object') {
                return label;
            }

            return label[Shopware.Store.get('session').currentLocale] ?? label['en-GB'] ?? Object.values(label)[0];
        },
    },
});
