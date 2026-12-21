import template from './zen-wizard-index.html.twig';
import './zen-wizard-index.scss';
import '../../component/zen-theme-wizard-shop-mock';
import { registerPreviewFont, unregisterPreviewFont } from '../../../zen-theme-font/helper/zen-font.helper';

const { Component, Mixin } = Shopware;
const { Criteria } = Shopware.Data;
const httpClient = Shopware.Application.getContainer('init').httpClient;

const PLUGIN_NAME = 'zenitPlatformHorizon';
const THEME_PREFIX = 'zenitPlatform';
const PRESET_API = '/zen/theme/horizon';

const STEPS = ['logos', 'global', 'header', 'colors', 'typography', 'productImages', 'gallery'];
const LOGO_FIELDS = ['sw-logo-desktop', 'sw-logo-tablet', 'sw-logo-mobile', 'sw-logo-favicon'];

const GALLERY_MODES = ['slider', 'scroller', 'grid'];

// the font selects hold a font of the theme, 'custom' or the id of a font of the font management
const FONT_FOLDER_ID = /^[0-9a-f]{32}$/;

const GALLERY_FAN_ORDER = ['scroller', 'slider', 'grid'];

const GALLERY_IMAGES = {
    slider: ['wizard-floor-lamp-01.webp', 'wizard-floor-lamp-02.webp', 'wizard-floor-lamp-03.webp', 'wizard-floor-lamp-04.webp'],
    scroller: ['wizard-smartwatch-01.webp', 'wizard-smartwatch-02.webp', 'wizard-smartwatch-03.webp', 'wizard-smartwatch-04.webp'],
    grid: ['wizard-heavy-hoodie-01.webp', 'wizard-heavy-hoodie-02.webp', 'wizard-heavy-hoodie-03.webp', 'wizard-heavy-hoodie-04.webp'],
};

// the bar creeps up to this while the theme compiles
const SAVE_CREEP_LIMIT = 95;

const FALLBACK_IMAGE = `data:image/svg+xml,${encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 160 100"><rect width="160" height="100" fill="#d2eeed"/><rect x="24" y="22" width="112" height="14" rx="7" fill="#fff"/><rect x="24" y="46" width="52" height="32" rx="8" fill="#70bfbd"/><rect x="84" y="46" width="52" height="32" rx="8" fill="#fff"/></svg>')}`;

/**
 * The setup wizard. Changes stay in memory and are saved once at the end.
 */
Component.register('zen-theme-horizon-wizard-index', {
    template,

    inject: ['repositoryFactory', 'loginService', 'themeService', 'acl'],

    mixins: [Mixin.getByName('notification')],

    data() {
        return {
            previewFontFamilies: {},
            previewFontFaces: [],
            plugin: {},
            themes: [],
            themesLoading: false,
            selectedThemeId: '',

            themeConfig: {},
            currentThemeConfig: {},
            // values a child theme inherits
            baseThemeFields: {},
            configLoading: false,
            touched: {},

            // theme | preset | wizard | saving | done
            // a theme configuration skips the theme list
            view: this.$route?.query?.themeId ? 'preset' : 'theme',
            stepIndex: 0,
            progress: 0,
            progressStatus: '',
            stepStates: {},
            savedCount: 0,

            viewMode: 'carousel',
            presets: {},
            setPreviews: {},
            demoSets: [],
            presetsLoading: false,
            presetsFailed: false,
            selectedPresetKey: '',
            isApplyingPreset: false,

            mediaEntities: {},
            mediaModalField: null,

            aspectRatioExpanded: false,
        };
    },

    computed: {
        pluginRepository() {
            return this.repositoryFactory.create('plugin');
        },

        themeRepository() {
            return this.repositoryFactory.create('theme');
        },

        mediaRepository() {
            return this.repositoryFactory.create('media');
        },

        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },

        canEdit() {
            return this.acl.can('theme.editor');
        },

        selectedTheme() {
            return this.themes.find((theme) => theme.id === this.selectedThemeId) ?? null;
        },

        // the presets of the plugin's own demos start with this
        baseName() {
            return PLUGIN_NAME.replace(THEME_PREFIX, '').toLowerCase();
        },

        locale() {
            return Shopware.Store.get('session')?.currentLocale ?? 'en-GB';
        },

        stepKey() {
            return STEPS[this.stepIndex];
        },

        hasPreview() {
            return ['logos', 'global', 'header', 'colors', 'typography', 'productImages'].includes(this.stepKey);
        },

        isFirstStep() {
            return this.stepIndex === 0;
        },

        isLastStep() {
            return this.stepIndex === STEPS.length - 1;
        },

        stepperSteps() {
            return STEPS.map((key) => ({ key, label: this.$tc(`zen-theme-horizon-wizard.steps.${key}`) }));
        },

        stepVariants() {
            return STEPS.map((key, index) => {
                if (index < this.stepIndex) {
                    return 'success';
                }

                return index === this.stepIndex ? 'info' : 'disabled';
            });
        },

        isBusy() {
            return this.themesLoading || this.configLoading || this.isApplyingPreset;
        },

        presetItems() {
            const defaultKey = `${this.baseName}-1`;

            return Object.entries(this.presets)
                .map(([name, preset]) => ({
                    ...preset,
                    name,
                    previewUrl: this.setPreviews[String(preset.label).toLowerCase()] ?? preset.previewUrl,
                }))
                .sort((a, b) => Number(b.name === defaultKey) - Number(a.name === defaultKey));
        },

        viewOptions() {
            return [
                { value: 'carousel', icon: 'zen-carousel', label: this.$tc('zen-theme-horizon-wizard.preset.viewCarousel') },
                { value: 'grid', icon: 'zen-grid', label: this.$tc('zen-theme-horizon-wizard.preset.viewGrid') },
            ];
        },

        activePresetIndex() {
            return this.presetItems.findIndex((item) => item.name === this.selectedPresetKey);
        },

        themeImage() {
            return this.selectedTheme?.previewMedia?.url || FALLBACK_IMAGE;
        },

        savingChips() {
            return ['save', 'compile'].map((key) => ({
                key,
                label: this.$tc(`zen-theme-horizon-wizard.saving.steps.${key}`),
                state: this.stepStates[key] || 'pending',
            }));
        },


        galleryItems() {
            return GALLERY_FAN_ORDER.map((mode) => ({ mode, label: this.galleryModeLabel(mode) }));
        },

        canCreateChildTheme() {
            return this.acl.can('theme.creator') && this.$router.hasRoute('zen.theme.horizon.childtheme.index');
        },

        logoFields() {
            return LOGO_FIELDS;
        },

        // fonts of the font management chosen for the preview
        previewFontIds() {
            return ['base', 'headline']
                .map((kind) => this.fieldValue(`zen-font-family-${kind}-default`))
                .filter((value) => FONT_FOLDER_ID.test(value ?? ''));
        },

        productImageAspectRatio() {
            const width = parseFloat(this.fieldValue('zen-product-media-width'));
            const height = parseFloat(this.fieldValue('zen-product-media-height'));

            if (width && height) {
                return `${width} / ${height}`;
            }

            const raw = parseFloat(this.fieldValue('zen-product-media-ratio'));

            return raw ? `100 / ${raw}` : '1 / 1';
        },

        // with the overlay on, the colour only comes through the overlay
        productMediaBackground() {
            if (this.fieldValue('zen-product-media-color-overlay')) {
                return '#ffffff';
            }

            return this.fieldValue('zen-product-media-bg') || undefined;
        },

        iconSetFolder() {
            return this.fieldValue('zen-icon-set') || 'default';
        },

        logoUrl() {
            return this.mediaEntity('sw-logo-desktop')?.url ?? null;
        },
    },

    watch: {
        selectedThemeId() {
            this.loadConfig();
        },

        previewFontIds: {
            immediate: true,
            handler(ids) {
                this.loadPreviewFonts(ids);
            },
        },
    },

    created() {
        this.loadPlugin().then(() => {
            this.loadPresets();
            this.loadSetPreviews();
        });
        this.loadThemes();
    },

    beforeUnmount() {
        unregisterPreviewFont(this.previewFontFaces);
        window.clearInterval(this.creepTimer);
    },

    methods: {
        loadPlugin() {
            const criteria = new Criteria();
            criteria.addFilter(Criteria.equals('plugin.name', PLUGIN_NAME));

            return this.pluginRepository
                .search(criteria, Shopware.Context.api)
                .then((result) => {
                    this.plugin = result.first() ?? {};
                })
                .catch(() => {
                    this.plugin = {};
                });
        },

        getBasicHeaders() {
            return {
                Accept: 'application/json',
                Authorization: `Bearer ${this.loginService.getToken()}`,
                'Content-Type': 'application/json',
            };
        },

        post(url, data) {
            return httpClient({
                method: 'post',
                headers: this.getBasicHeaders(),
                url,
                responseType: 'json',
                data,
            }).then((response) => response.data);
        },

        // children first, the theme of this plugin last
        async loadThemes() {
            this.themesLoading = true;

            try {
                const criteria = new Criteria(1, 500);
                criteria.addAssociation('previewMedia');
                criteria.addSorting(Criteria.sort('name', 'ASC'));

                const result = [...await this.themeRepository.search(criteria, Shopware.Context.api)];
                const byId = new Map(result.map((theme) => [theme.id, theme]));

                // a theme counts as installed once its plugin is, duplicates follow the theme's flag
                const pluginCriteria = new Criteria(1, 500);
                pluginCriteria.addFilter(Criteria.not('AND', [Criteria.equals('installedAt', null)]));

                const installedNames = new Set(
                    [...await this.pluginRepository.search(pluginCriteria, Shopware.Context.api)].map((plugin) => plugin.name),
                );
                const isInstalled = (theme) => (theme.technicalName
                    ? theme.technicalName === PLUGIN_NAME || installedNames.has(theme.technicalName)
                    : theme.active);

                const isOwnTheme = (theme) => {
                    const seen = new Set();
                    let current = theme;

                    while (current && !seen.has(current.id) && isInstalled(current)) {
                        if (current.technicalName === PLUGIN_NAME) {
                            return true;
                        }

                        seen.add(current.id);
                        current = byId.get(current.parentThemeId);
                    }

                    return false;
                };

                const own = result.filter(isOwnTheme);
                const ownIds = new Set(own.map((theme) => theme.id));
                const ordered = [];
                const walk = (theme) => {
                    own.filter((child) => child.parentThemeId === theme.id).forEach(walk);
                    ordered.push(theme);
                };

                own.filter((theme) => !ownIds.has(theme.parentThemeId)).forEach(walk);

                this.themes = ordered;

                const requested = this.$route?.query?.themeId;

                const requestedTheme = this.themes.find((theme) => theme.id === requested);

                this.selectedThemeId = requestedTheme?.id ?? this.themes[0]?.id ?? '';

                this.view = requestedTheme ? 'preset' : 'theme';
            } catch (error) {
                this.themes = [];
                this.selectedThemeId = '';
                this.view = 'theme';
            } finally {
                this.themesLoading = false;
            }
        },

        startPresetChoice() {
            this.view = 'preset';
        },

        async applyPresetAndContinue() {
            if (!(await this.applyPreset())) {
                return;
            }

            this.stepIndex = 0;
            this.view = 'wizard';
        },

        continueWithCurrent() {
            this.stepIndex = 0;
            this.view = 'wizard';
        },

        async loadConfig() {
            const themeId = this.selectedThemeId;

            this.themeConfig = {};
            this.currentThemeConfig = {};
            this.baseThemeFields = {};
            this.touched = {};
            this.mediaEntities = {};

            if (!themeId) {
                return;
            }

            this.configLoading = true;

            try {
                const config = await this.themeService.getConfiguration(themeId);

                if (themeId !== this.selectedThemeId) {
                    return;
                }

                this.themeConfig = config.fields;
                this.currentThemeConfig = config.currentFields;
                this.baseThemeFields = config.baseThemeFields ?? {};
                this.loadMediaEntities(LOGO_FIELDS);
            } catch (error) {
                this.createNotificationError({
                    title: this.$t('global.default.error'),
                    message: this.$t('zen-theme-horizon-wizard.messages.loadError'),
                });
            } finally {
                this.configLoading = false;
            }
        },

        async loadPresets() {
            this.presetsLoading = true;
            this.presetsFailed = false;

            try {
                const { data } = await httpClient({
                    method: 'get',
                    headers: this.getBasicHeaders(),
                    url: `${PRESET_API}/fetch-demo-presets`,
                    params: { version: this.plugin.version ?? '' },
                    responseType: 'json',
                });

                this.presets = data?.demos ?? {};
                this.selectDefaultPreset();
            } catch (error) {
                this.presets = {};
                this.presetsFailed = true;
            } finally {
                this.presetsLoading = false;
            }
        },

        // the sharp full-page screenshots of the demo sets, matched by name
        async loadSetPreviews() {
            try {
                const { data } = await httpClient({
                    method: 'get',
                    headers: this.getBasicHeaders(),
                    url: `${PRESET_API}/demodata/overview`,
                    params: { version: this.plugin.version ?? '' },
                    responseType: 'json',
                });

                this.demoSets = data?.sets ?? [];
                this.setPreviews = Object.fromEntries(
                    (data?.sets ?? [])
                        .filter((set) => set.previewUrl)
                        .map((set) => [String(set.label).toLowerCase(), set.previewUrl]),
                );
            } catch (error) {
                this.demoSets = [];
                this.setPreviews = {};
            }
        },

        // never start blank: the theme's own first demo is preselected
        selectDefaultPreset() {
            if (this.selectedPresetKey || !this.presetItems.length) {
                return;
            }

            const own = this.presetItems.find((item) => item.theme === this.baseName);

            this.selectedPresetKey = (own ?? this.presetItems[0]).name;
        },

        // the carousel wraps round
        onPresetSelect(index) {
            const count = this.presetItems.length;

            if (!count) {
                return;
            }

            this.selectedPresetKey = this.presetItems[((index % count) + count) % count].name;
        },

        setViewMode(mode) {
            this.viewMode = mode;
        },

        // Applies in memory. A blank image field needs a blank, media fields cannot be empty.
        async applyPreset() {
            if (!this.selectedPresetKey) {
                return true;
            }

            const preset = this.presets[this.selectedPresetKey];

            if (!preset) {
                return true;
            }

            this.isApplyingPreset = true;

            try {
                const { data } = await httpClient({
                    method: 'get',
                    headers: this.getBasicHeaders(),
                    url: `${PRESET_API}/fetch-config-preset`,
                    params: { theme: preset.theme, version: this.plugin.version ?? '', demo: preset.demo },
                    responseType: 'json',
                });
                const fields = data?.config?.fields;

                if (!fields) {
                    throw new Error('Empty preset.');
                }

                const normalized = { ...fields };

                if ((normalized['zen-layout-bg-img']?.value ?? '') === '') {
                    normalized['zen-layout-bg-img'] = { ...normalized['zen-layout-bg-img'], value: ' ' };
                }

                const processed = (await this.post(`${PRESET_API}/config-preset-processor`, normalized))[0];

                Object.entries(processed).forEach(([key, field]) => this.setFieldValue(key, field?.value ?? null, false));
                this.loadMediaEntities(Object.keys(processed));

                return true;
            } catch (error) {
                this.createNotificationWarning({
                    title: this.$tc('global.default.warning'),
                    message: error?.response?.data?.errors?.[0]?.detail ?? this.$t('zen-theme-horizon-wizard.messages.presetError'),
                });

                return false;
            } finally {
                this.isApplyingPreset = false;
            }
        },

        fieldValue(fieldName) {
            const field = this.currentThemeConfig[fieldName];

            if (field?.value !== null && field?.value !== undefined) {
                return field.value;
            }

            return field?.isInherited ? this.baseThemeFields[fieldName]?.value ?? null : null;
        },

        setFieldValue(fieldName, value, loadMedia = true) {
            this.currentThemeConfig[fieldName] = { ...this.currentThemeConfig[fieldName], value, isInherited: false };
            this.touched[fieldName] = true;

            if (loadMedia && this.themeConfig[fieldName]?.type === 'media') {
                this.loadMediaEntity(fieldName);
            }
        },

        // colour fields can default to a reference like "$sw-color-brand-primary", resolved at compile time
        resolveColorValue(fieldName) {
            const raw = this.fieldValue(fieldName);

            if (typeof raw === 'string' && raw.startsWith('$')) {
                return this.fieldValue(raw.slice(1)) || undefined;
            }

            return raw || undefined;
        },

        // theme.json's marker for dependent fields
        fieldLabel(fieldName) {
            return (this.themeConfig[fieldName]?.label ?? '').replace(/^\[!]\s*/, '');
        },

        fieldHelp(fieldName) {
            return this.themeConfig[fieldName]?.helpText ?? '';
        },

        // the API leaves the option labels untranslated
        fieldOptions(fieldName) {
            const options = this.themeConfig[fieldName]?.custom?.options ?? [];

            return options.map((option) => ({
                value: option.value,
                label: typeof option.label === 'string'
                    ? option.label
                    : option.label?.[this.locale] ?? option.label?.['en-GB'] ?? option.value,
            }));
        },

        hasField(fieldName) {
            return !!this.themeConfig[fieldName];
        },

        filterFields(fieldNames) {
            return fieldNames.filter((fieldName) => this.hasField(fieldName));
        },

        mediaEntity(fieldName) {
            return this.mediaEntities[fieldName] ?? null;
        },

        // one request for all media fields: logos often share one entity
        async loadMediaEntities(fieldNames) {
            const mediaFields = fieldNames.filter((fieldName) => this.themeConfig[fieldName]?.type === 'media');
            // only real ids, any other value fails the whole request
            const ids = [...new Set(mediaFields.map((fieldName) => this.fieldValue(fieldName)))]
                .filter((id) => typeof id === 'string' && /^[0-9a-f]{32}$/i.test(id));
            const entities = {};

            if (ids.length) {
                try {
                    const result = await this.mediaRepository.search(new Criteria(1, ids.length).setIds(ids), Shopware.Context.api);

                    result.forEach((entity) => {
                        entities[entity.id] = entity;
                    });
                } catch (error) {
                    // the fields stay empty
                }
            }

            const next = { ...this.mediaEntities };

            mediaFields.forEach((fieldName) => {
                const entity = entities[this.fieldValue(fieldName)];

                if (entity) {
                    next[fieldName] = entity;
                } else {
                    delete next[fieldName];
                }
            });

            this.mediaEntities = next;
        },

        async loadMediaEntity(fieldName) {
            const mediaId = this.fieldValue(fieldName);
            const { [fieldName]: removed, ...rest } = this.mediaEntities;

            if (!mediaId) {
                this.mediaEntities = rest;

                return;
            }

            try {
                const entity = await this.mediaRepository.get(mediaId);

                this.mediaEntities = entity ? { ...this.mediaEntities, [fieldName]: entity } : rest;
            } catch (error) {
                this.mediaEntities = rest;
            }
        },

        uploadTag(fieldName) {
            return `zen-wizard-${fieldName}`;
        },

        onMediaUploadFinish(fieldName, { targetId }) {
            this.setFieldValue(fieldName, targetId);
        },

        openMediaModal(fieldName) {
            this.mediaModalField = fieldName;
        },

        closeMediaModal() {
            this.mediaModalField = null;
        },

        onMediaModalSelectionChange(mediaItems) {
            if (mediaItems.length !== 1 || !this.mediaModalField) {
                return;
            }

            const media = mediaItems[0];

            this.mediaEntities = { ...this.mediaEntities, [this.mediaModalField]: media };
            this.setFieldValue(this.mediaModalField, media.id);
        },

        // "'Poppins', sans-serif [200, regular]" -> "'Poppins', sans-serif"
        fontFamily(fieldName) {
            const raw = this.fieldValue(fieldName);

            return !raw || raw === 'custom' || FONT_FOLDER_ID.test(raw) ? null : raw.replace(/\s*\[.*]\s*$/, '');
        },

        previewFontFamily(kind) {
            const defaultField = `zen-font-family-${kind}-default`;
            const value = this.fieldValue(defaultField);

            if (FONT_FOLDER_ID.test(value ?? '')) {
                return this.previewFontFamilies[value] ? `'${this.previewFontFamilies[value]}', sans-serif` : null;
            }

            if (value !== 'custom') {
                return this.fontFamily(defaultField);
            }

            return this.fieldValue(kind === 'base' ? 'sw-font-family-base' : 'sw-font-family-headline') || null;
        },

        async loadPreviewFonts(ids) {
            unregisterPreviewFont(this.previewFontFaces);
            this.previewFontFaces = [];
            this.previewFontFamilies = {};

            if (!ids.length) {
                return;
            }

            const criteria = new Criteria(1, ids.length);
            criteria.setIds([...new Set(ids)]);
            criteria.addAssociation('media');

            try {
                const folders = await this.repositoryFactory.create('media_folder').search(criteria);
                const families = {};
                const faces = [];

                folders.forEach((folder) => {
                    const preview = registerPreviewFont(folder);
                    families[folder.id] = preview.family;
                    faces.push(...preview.faces);
                });

                this.previewFontFamilies = families;
                this.previewFontFaces = faces;
            } catch {
                // the preview falls back to the font-type fields
            }
        },

        galleryModeLabel(mode) {
            return this.fieldOptions('zen-product-gallery-mode').find((option) => option.value === mode)?.label ?? mode;
        },

        galleryImagePath(mode, index) {
            const images = GALLERY_IMAGES[mode];

            return this.assetFilter(`/zenitplatformhorizon/administration/static/img/wizard/products/${images[index % images.length]}`);
        },

        fanStyle(index) {
            const offset = index - (GALLERY_MODES.length - 1) / 2;

            return {
                '--zen-fan-rotate': `${offset * 7}deg`,
                '--zen-fan-lift': `${Math.abs(offset) ** 2 * 18}px`,
            };
        },

        selectGalleryMode(mode) {
            this.setFieldValue('zen-product-gallery-mode', mode);
        },

        goToStep(index) {
            if (index < 0 || index >= STEPS.length || index === this.stepIndex || this.isBusy) {
                return;
            }

            this.stepIndex = index;
        },

        async next() {
            if (this.isBusy) {
                return;
            }

            if (this.isLastStep) {
                await this.finish();

                return;
            }

            this.stepIndex += 1;
        },

        back() {
            if (this.isBusy) {
                return;
            }

            if (this.isFirstStep) {
                this.view = 'preset';

                return;
            }

            this.stepIndex -= 1;
        },

        // one step back within the flow, the dashboard only from its start
        smartBarBack() {
            if (this.isBusy || this.view === 'saving') {
                return;
            }

            if (this.view === 'wizard') {
                this.back();

                return;
            }

            if (this.view === 'preset' || this.view === 'done') {
                this.view = 'theme';

                return;
            }

            this.$router.push({ name: this.$route.meta.parentPath });
        },

        startCreep() {
            return window.setInterval(() => {
                if (this.progress < SAVE_CREEP_LIMIT) {
                    this.progress += 1;
                }
            }, 600);
        },

        // Only the changed values are sent, the theme keeps the rest.
        async finish() {
            const keys = Object.keys(this.touched);

            this.savedCount = keys.length;

            if (!keys.length || !this.selectedThemeId) {
                this.view = 'done';

                return;
            }

            const config = Object.fromEntries(keys.map((key) => [
                key,
                { value: this.fieldValue(key), isInherited: false },
            ]));

            this.view = 'saving';
            this.progress = 5;
            this.progressStatus = this.$tc('zen-theme-horizon-wizard.saving.status.save');
            this.stepStates = { save: 'active' };
            this.creepTimer = this.startCreep();

            try {
                // compiling can exceed the admin's 30s default
                await httpClient.patch(`/_action/theme/${this.selectedThemeId}`, { config }, {
                    params: { reset: true, validate: true },
                    headers: this.getBasicHeaders(),
                    timeout: 0,
                });
            } catch (error) {
                window.clearInterval(this.creepTimer);
                this.view = 'wizard';

                this.createNotificationError({
                    title: this.$t('global.default.error'),
                    message: error?.response?.data?.errors?.[0]?.detail ?? this.$t('zen-theme-horizon-wizard.messages.saveError'),
                });

                return;
            }

            window.clearInterval(this.creepTimer);
            this.stepStates = { save: 'done', compile: 'done' };
            this.progress = 100;
            this.progressStatus = this.$tc('zen-theme-horizon-wizard.saving.status.done');

            await new Promise((resolve) => {
                setTimeout(resolve, 600);
            });

            this.touched = {};
            this.view = 'done';
        },

        restart() {
            this.view = 'preset';
            this.stepIndex = 0;
            this.loadConfig();
        },

        openConfig() {
            if (this.selectedThemeId) {
                // the configuration page advertises the wizard once, not again right after it
                try {
                    localStorage.setItem(`zenWizardPromoShown:${this.selectedThemeId}`, '1');
                } catch (error) {
                    // storage blocked
                }

                this.$router.push({ name: 'sw.theme.manager.detail', params: { id: this.selectedThemeId } });
            }
        },

        openChildTheme() {
            this.$router.push({ name: 'zen.theme.horizon.childtheme.index' });
        },

        openDemodata() {
            const label = this.presets[this.selectedPresetKey]?.label;

            this.$router.push({
                name: 'zen.theme.horizon.demodata.index',
                query: { mode: 'demodata', ...(label ? { set: label } : {}) },
            });
        },

    },
});