import template from './zen-demodata-index.html.twig';
import './zen-demodata-index.scss';

const { Component, Mixin } = Shopware;
const { Criteria } = Shopware.Data;
const httpClient = Shopware.Application.getContainer('init').httpClient;

const PLUGIN_NAME = 'zenitPlatformHorizon';
const API = '/zen/theme/horizon/demodata';
const PRESET_API = '/zen/theme/horizon';

// how far the bar may creep while the theme is saved and compiled, which takes a while
const SAVE_CREEP_LIMIT = 95;

// The import runs as a series of small requests so the loading screen can show real progress.
// The weights are roughly how long each part takes (products scale with their count).
const PRODUCT_BATCH_SIZE = 3;

// the footer is the same in every set, so it is listed once among the imported data
const FOOTER_ENTRY = '__footer';
// what can be assigned to a sales channel after the import, and the area each one needs
const ASSIGN_TARGETS = [
    { key: 'navigation', area: 'categories' },
    { key: 'footer', area: 'footer' },
    { key: 'service', area: 'service' },
];
// belong to no specific set, listed under "general"
const GENERAL_AREAS = ['footer', 'service', 'manufacturer'];
// the order an import runs in: pages come last, they link to the categories and products
const IMPORT_ORDER = ['categories', 'manufacturer', 'products', 'footer', 'service', 'home', 'categoryPage', 'productPage'];
const STEP_WEIGHTS = {
    categories: 6,
    product: 8,
    footer: 10,
    service: 8,
    manufacturer: 3,
    home: 9,
    categoryPage: 2,
    productPage: 7,
};

Component.register('zen-theme-horizon-demodata-index', {
    template,

    inject: ['repositoryFactory', 'loginService', 'themeService'],

    mixins: [Mixin.getByName('notification')],

    data() {
        return {
            plugin: {},
            // null: the start page, 'demodata' or 'config': the flow that was chosen
            mode: ['config', 'demodata'].find((mode) => mode === (this.$route?.meta?.zenMode ?? this.$route?.query?.mode)) ?? null,
            sets: [],
            footer: { present: 0, expected: 0 },
            service: { present: 0, expected: 0 },
            manufacturer: { present: 0, expected: 0 },
            salesChannels: [],
            assignChannelId: '',
            assignTargets: {},
            assignedTargets: [],
            assignBusy: false,
            presets: [],
            themePickerOpen: false,
            themes: [],
            themesLoading: false,
            selectedThemeId: '',
            configResult: null,
            configSteps: [{ key: 'load' }, { key: 'prepare' }, { key: 'save' }],
            isLoading: false,
            loadFailed: false,
            step: 1,
            activeIndex: 0,
            viewMode: 'carousel',
            busySet: null,
            progress: 0,
            progressStatus: '',
            stepStates: {},
            manageOpen: false,
            manageOpenSets: {},
            manageSelection: {},
            confirmRemoveOpen: false,
            manageBusy: false,
            startLoading: true,
            // what the last removal had to keep because it is still in use, see removeIssueGroups
            removeIssues: [],
            importResult: null,
            importedOptions: {},
            selection: {},
            options: [
                { key: 'home', page: true },
                { key: 'categories' },
                { key: 'products' },
                { key: 'footer' },
                { key: 'service' },
                { key: 'manufacturer' },
                { key: 'categoryPage', page: true },
                { key: 'productPage', page: true },
            ],
        };
    },

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },

        // the import options in two groups: what belongs to the set, and what belongs to no set
        optionGroups() {
            return [
                { key: 'set', options: this.options.filter((option) => !GENERAL_AREAS.includes(option.key)) },
                { key: 'general', options: this.options.filter((option) => GENERAL_AREAS.includes(option.key)) },
            ];
        },

        // the views of the set list, in the order of the toggle
        viewOptions() {
            return [
                { value: 'carousel', icon: 'zen-carousel', label: this.$tc('zen-theme-horizon-demodata.select.viewCarousel') },
                { value: 'grid', icon: 'zen-grid', label: this.$tc('zen-theme-horizon-demodata.select.viewGrid') },
            ];
        },

        pluginRepository() {
            return this.repositoryFactory.create('plugin');
        },

        percent() {
            return Math.min(100, Math.max(0, Math.round(this.progress)));
        },

        configItems() {
            return this.sets.flatMap((set) => {
                const preset = this.presets.find((entry) => entry.label.toLowerCase() === set.label.toLowerCase());

                return preset ? [{ ...set, theme: preset.theme, demo: preset.demo, url: preset.url }] : [];
            });
        },

        items() {
            return this.mode === 'config' ? this.configItems : this.sets;
        },

        activeSet() {
            return this.items[this.activeIndex] ?? null;
        },

        selectedTheme() {
            return this.themes.find((theme) => theme.id === this.selectedThemeId) ?? null;
        },

        loadingAreas() {
            if (this.mode === 'config') {
                return this.configSteps.map((step) => ({
                    key: step.key,
                    label: this.$tc(`zen-theme-horizon-demodata.configSteps.${step.key}`),
                }));
            }

            return [...this.options]
                .sort((a, b) => IMPORT_ORDER.indexOf(a.key) - IMPORT_ORDER.indexOf(b.key))
                .filter((option) => this.activeSet && this.isSelected(this.activeSet, option.key))
                .map((option) => ({
                    key: option.key,
                    label: this.$tc(`zen-theme-horizon-demodata.options.${option.key}`),
                }));
        },

        loadingChips() {
            return this.loadingAreas.map((area) => ({ ...area, state: this.stepStates[area.key] || 'pending' }));
        },

        doneChips() {
            return this.resultChips.map((chip) => ({ key: chip.key, label: chip.text, state: 'done' }));
        },

        manageGroups() {
            return this.importedGroups.map((group) => ({
                key: group.key,
                title: this.$tc(`zen-theme-horizon-demodata.manage.groups.${group.key}`),
                entries: group.entries.map((entry) => ({
                    key: entry.set.name,
                    title: entry.set.label,
                    meta: this.setSummary(entry),
                    image: entry.set.previewUrl ? this.thumbUrl(entry.set) : '',
                    icon: entry.set.name.endsWith('manufacturer') ? 'regular-copy' : 'regular-align-left',
                    state: this.setSelectionState(entry),
                    open: this.isManageOpen(entry.set),
                    rows: entry.rows.map((row) => ({
                        key: row.key,
                        title: this.$tc(`zen-theme-horizon-demodata.options.${row.key}`),
                        description: row.meta || '',
                        checked: this.isAreaSelected(entry.set, row.key),
                    })),
                })),
            }));
        },

        // sets that have demo data in the shop, with the areas that exist, and the footer as one more entry
        importedSets() {
            const entries = this.sets
                .filter((set) => set.status !== 'none')
                .map((set) => ({ set, rows: this.rowsFor(set) }));

            GENERAL_AREAS
                .filter((key) => this[key].present > 0)
                .forEach((key) => {
                    entries.push({
                        set: {
                            name: `${FOOTER_ENTRY}-${key}`,
                            label: this.$tc(`zen-theme-horizon-demodata.options.${key}`),
                            previewUrl: null,
                        },
                        rows: [{
                            key,
                            present: this[key].present,
                            meta: `${this[key].present} ${this.$tc(`zen-theme-horizon-demodata.types.${key === 'manufacturer' ? 'manufacturers' : 'categories'}`)}`,
                        }],
                    });
                });

            return entries;
        },

        assignOptions() {
            return ASSIGN_TARGETS.filter((target) => this.importedOptions[target.area]);
        },

        salesChannelOptions() {
            return this.salesChannels.map((channel) => ({ value: channel.id, label: channel.name }));
        },

        showAssign() {
            return this.mode === 'demodata' && this.assignOptions.length > 0 && this.salesChannels.length > 0;
        },

        manageTotalSelected() {
            return Object.values(this.manageSelection).reduce(
                (sum, areas) => sum + Object.values(areas).filter(Boolean).length,
                0
            );
        },

        removalSummary() {
            return this.importedSets
                .map((entry) => ({
                    name: entry.set.name,
                    label: entry.set.label,
                    areas: this.setSelectedKeys(entry)
                        .map((key) => this.$tc(`zen-theme-horizon-demodata.options.${key}`))
                        .join(', '),
                }))
                .filter((entry) => entry.areas !== '');
        },

        removeIssueGroups() {
            const maxLines = 8;

            return this.removeIssues.map((entry, index) => {
                const lines = entry.items.slice(0, maxLines).map((item) => this.describeIssue(item));

                if (entry.items.length > maxLines) {
                    lines.push([{ text: this.$t('zen-theme-horizon-demodata.removeIssues.more', { count: entry.items.length - maxLines }), strong: false }]);
                }

                const area = this.$tc(`zen-theme-horizon-demodata.removeIssues.areas.${entry.area}`);

                return {
                    key: `${entry.set}-${entry.area}-${index}`,
                    heading: entry.set ? `${entry.set} · ${area}` : area,
                    lines,
                };
            });
        },

        importedGroups() {
            return [
                { key: 'sets', entries: this.importedSets.filter((entry) => !entry.set.name.startsWith(FOOTER_ENTRY)) },
                { key: 'general', entries: this.importedSets.filter((entry) => entry.set.name.startsWith(FOOTER_ENTRY)) },
            ].filter((group) => group.entries.length > 0);
        },

        hasImported() {
            return this.importedSets.length > 0;
        },

        resultChips() {
            if (this.mode === 'config') {
                return this.configResult
                    ? [
                        { key: 'theme', text: this.configResult.themeName },
                        {
                            key: 'settings',
                            text: this.$tc('zen-theme-horizon-demodata.configDone.settings', this.configResult.count, {
                                count: this.configResult.count,
                            }),
                        },
                    ]
                    : [];
            }

            if (!this.importResult) {
                return [];
            }

            return this.options
                .filter((option) => this.importedOptions[option.key])
                .map((option) => {
                    const label = this.$tc(`zen-theme-horizon-demodata.options.${option.key}`);
                    const count = this.importResult[option.key];

                    return {
                        key: option.key,
                        text: count > 0 ? `${count} ${this.$tc(`zen-theme-horizon-demodata.types.${option.key}`)}` : label,
                    };
                });
        },
    },

    created() {
        // the plugin's version tells the API which sets and presets this theme may import
        this.getPlugin().then(() => {
            const mode = this.$route?.meta?.zenMode ?? this.$route?.query?.mode;

            if (mode === 'config' || mode === 'demodata') {
                this.chooseMode(mode);

                return;
            }

            this.loadStartOverview();
        });
    },

    watch: {
        // the menu entries of the flows share this page, switching between them keeps the component
        '$route.name'() {
            const mode = this.$route?.meta?.zenMode ?? null;

            if (mode === this.mode || this.busySet) {
                return;
            }

            if (mode) {
                this.chooseMode(mode);

                return;
            }

            this.backToStart();
        },
    },

    mounted() {
        document.addEventListener('click', this.onDocumentClick, true);
    },

    beforeUnmount() {
        document.removeEventListener('click', this.onDocumentClick, true);
    },

    metaInfo() {
        return {
            title: this.$createTitle(),
        };
    },

    methods: {
        getPlugin() {
            const pluginCriteria = new Criteria();
            pluginCriteria.addFilter(
                Criteria.equals('plugin.name', PLUGIN_NAME)
            );

            return this.pluginRepository
                .search(pluginCriteria, Shopware.Context.api)
                .then((searchResult) => {
                    this.plugin = searchResult.first() ?? {};
                });
        },

        getBasicHeaders() {
            return {
                Accept: 'application/json',
                Authorization: `Bearer ${this.loginService.getToken()}`,
                'Content-Type': 'application/json',
            };
        },

        previewUrl(set) {
            return set.previewUrl;
        },

        thumbUrl(set) {
            return set.thumbUrl || set.previewUrl;
        },

        goTo(number) {
            if (this.busySet || number === 3) {
                return;
            }

            if (number <= this.step + 1) {
                this.step = number;
            }
        },

        proceed() {
            if (this.mode === 'config') {
                return this.openThemePicker();
            }

            return this.goTo(2);
        },

        // the configuration of the theme the configuration was imported into
        openThemeConfig() {
            if (this.configResult?.themeId) {
                this.$router.push({ name: 'sw.theme.manager.detail', params: { id: this.configResult.themeId } });
            }
        },

        continueWithDemodata() {
            const name = this.activeSet?.name;

            this.mode = 'demodata';
            this.configResult = null;
            this.importResult = null;
            this.activeIndex = Math.max(this.sets.findIndex((set) => set.name === name), 0);
            this.step = 1;
        },

        // from the start page into one of the two flows, what it shows is loaded on the way in
        chooseMode(mode) {
            this.mode = mode;
            this.step = 1;
            this.activeIndex = 0;
            this.loadFailed = false;

            return this.reload();
        },

        onDocumentClick(event) {
            const link = event.target?.closest?.('a[href*="#/"]');

            if (!link || !this.mode || this.busySet) {
                return;
            }

            const path = link.getAttribute('href').replace(/^.*#/, '').split('?')[0];

            if (path === this.$route.path) {
                const routeMode = this.$route?.meta?.zenMode;

                routeMode ? this.chooseMode(routeMode) : this.backToStart();
            }
        },

        // one step back within the flow, the dashboard only from its start
        smartBarBack() {
            if (this.busySet) {
                return;
            }

            if (this.mode && this.step > 1) {
                this.step = 1;
                this.importResult = null;
                this.configResult = null;

                return;
            }

            const routeMode = this.$route?.meta?.zenMode ?? null;

            if (this.mode && this.mode !== routeMode) {
                routeMode ? this.chooseMode(routeMode) : this.backToStart();

                return;
            }

            this.$router.push({ name: this.$route.meta.parentPath });
        },

        backToStart() {
            if (this.busySet) {
                return;
            }

            this.mode = null;
            this.step = 1;
            this.loadFailed = false;
            this.importResult = null;
            this.configResult = null;

            if (this.$route?.query?.mode) {
                this.$router.replace({ query: {} });
            } else if (this.$route?.meta?.zenMode) {
                this.$router.replace({ name: 'zen.theme.horizon.demodata.index' });
            }

            this.loadStartOverview();
        },

        async loadStartOverview() {
            this.manageSelection = {};
            this.removeIssues = [];
            this.startLoading = true;

            await this.loadOverview();

            this.startLoading = false;
        },

        async reload() {
            if (this.mode === 'config') {
                this.isLoading = true;
                this.loadFailed = false;

                await Promise.all([this.loadOverview(), this.loadPresets()]);

                this.loadFailed = this.configItems.length === 0;
                this.selectDefault();

                return;
            }

            await this.loadOverview();
            this.selectDefault();
        },

        // the set named in the route else the one the API decides
        selectDefault() {
            const wanted = String(this.$route?.query?.set ?? '').toLowerCase();
            const wantedIndex = wanted ? this.items.findIndex((item) => String(item.label).toLowerCase() === wanted) : -1;

            this.select(wantedIndex >= 0 ? wantedIndex : Math.max(this.items.findIndex((item) => item.isDefault), 0));
        },

        // infinite: the carousel wraps, offsets run from -floor(n/2) to +floor(n/2)
        select(index) {
            const count = this.items.length;

            if (count === 0) {
                return;
            }

            this.activeIndex = ((index % count) + count) % count;
        },

        setViewMode(mode) {
            this.viewMode = mode;
        },

        // The badges on a set's preview
        setBadges(set) {
            if (!set) {
                return [];
            }

            const locale = String(Shopware.Store.get('session').currentLocale ?? '').toLowerCase().startsWith('de') ? 'de' : 'en';
            const badges = [];

            if (set.isNew) {
                badges.push({ label: this.$tc('zen-theme-horizon-demodata.badge.new'), color: '#1a1a1a' });
            }

            (set.badges ?? []).forEach((badge) => {
                badges.push({ label: badge.label?.[locale] ?? badge.label?.en ?? '', color: badge.color });
            });

            return badges.filter((badge) => badge.label && /^#[0-9a-f]{6}$/i.test(badge.color)).map((badge) => {
                const [red, green, blue] = [1, 3, 5].map((start) => parseInt(badge.color.slice(start, start + 2), 16) / 255)
                    .map((value) => (value <= 0.03928 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4));
                const luminance = 0.2126 * red + 0.7152 * green + 0.0722 * blue;

                return {
                    label: badge.label,
                    style: { background: badge.color, color: luminance > 0.4 ? '#1a1a1a' : '#ffffff' },
                };
            });
        },

        isSelected(set, key) {
            return this.selection[set.name]?.[key] ?? true;
        },

        setSelected(set, key, value) {
            this.selection = {
                ...this.selection,
                [set.name]: { ...this.selection[set.name], [key]: !!value },
            };
        },

        hasSelection(set) {
            return this.options.some((option) => this.isSelected(set, option.key));
        },

        // what a card says it contains: the number of items, a page is always one layout
        optionCount(set, option) {
            if (option.page) {
                return String(set.counts.pageRoles?.[option.key]?.expected ?? 1);
            }

            const expected = GENERAL_AREAS.includes(option.key) ? this[option.key].expected : set.counts[option.key]?.expected;

            return expected ? String(expected) : '';
        },

        selectedOptions(set) {
            return Object.fromEntries(
                this.options.map((option) => [
                    option.key,
                    this.isSelected(set, option.key),
                ])
            );
        },

        isBusy(set) {
            return this.busySet === set.name;
        },

        loadOverview() {
            this.isLoading = true;
            this.loadFailed = false;

            return httpClient({
                method: 'get',
                headers: this.getBasicHeaders(),
                url: `${API}/overview`,
                params: { version: this.plugin.version ?? '' },
                responseType: 'json',
            })
                .then((response) => {
                    this.sets = response.data.sets;
                    this.footer = response.data.footer ?? { present: 0, expected: 0 };
                    this.service = response.data.service ?? { present: 0, expected: 0 };
                    this.manufacturer = response.data.manufacturer ?? { present: 0, expected: 0 };
                })
                .catch(() => {
                    // the sets come from the Zenit server, without them there is nothing to show
                    this.loadFailed = true;
                })
                .finally(() => {
                    this.isLoading = false;
                });
        },

        // the presets carry what the configuration import needs: the theme and the number of the demo
        loadPresets() {
            return httpClient({
                method: 'get',
                headers: this.getBasicHeaders(),
                url: `${PRESET_API}/fetch-demo-presets`,
                params: { version: this.plugin.version ?? '' },
                responseType: 'json',
            })
                .then((response) => {
                    this.presets = Object.values(response.data?.demos ?? {});
                })
                .catch(() => {
                    this.presets = [];
                });
        },

        // the theme of this plugin and everything made of it, the one the preset was made for comes first.
        async openThemePicker() {
            if (this.busySet || !this.activeSet || this.themesLoading) {
                return;
            }

            this.themesLoading = true;

            const criteria = new Criteria(1, 500);
            criteria.addAssociation('salesChannels');
            criteria.addAssociation('previewMedia');
            criteria.addSorting(Criteria.sort('name', 'ASC'));

            try {
                const result = [...await this.repositoryFactory.create('theme').search(criteria, Shopware.Context.api)];
                const byId = new Map(result.map((theme) => [theme.id, theme]));

                // a theme counts as installed once its plugin is, duplicates have none and follow the theme's flag
                const pluginCriteria = new Criteria(1, 500);
                pluginCriteria.addFilter(Criteria.not('AND', [Criteria.equals('installedAt', null)]));

                const installedNames = new Set(
                    [...await this.repositoryFactory.create('plugin').search(pluginCriteria, Shopware.Context.api)].map((plugin) => plugin.name),
                );
                const isInstalled = (theme) => (theme.technicalName
                    ? theme.technicalName === PLUGIN_NAME || installedNames.has(theme.technicalName)
                    : theme.active);
                const own = String(this.activeSet.theme ?? '').toLowerCase();
                const matches = (theme) => own !== '' && (theme.technicalName ?? '').toLowerCase().includes(own);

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

                const sorted = result.filter(isOwnTheme).sort((a, b) => Number(matches(b)) - Number(matches(a)));

                // the parent theme goes last
                this.themes = [...sorted.filter((theme) => theme.technicalName !== PLUGIN_NAME), ...sorted.filter((theme) => theme.technicalName === PLUGIN_NAME)];
                this.selectedThemeId = this.themes[0]?.id ?? '';
            } catch (error) {
                this.themes = [];
                this.selectedThemeId = '';
            } finally {
                this.themesLoading = false;
            }

            if (!this.themes.length) {
                this.createNotificationWarning({
                    title: this.$tc('global.default.warning'),
                    message: this.$tc('zen-theme-horizon-demodata.themePicker.empty'),
                });

                return;
            }

            this.themePickerOpen = true;
        },

        closeThemePicker() {
            this.themePickerOpen = false;
        },

        // Media fields need a UUID instead of a url, which the backend resolves. An empty background
        // image has to be a blank because empty media fields are not possible.
        normalizePreset(fields) {
            const preset = { ...fields };

            Object.keys(preset).forEach((key) => {
                const value = preset[key]?.value ?? '';

                if (key === 'zen-layout-bg-img' && value === '') {
                    preset[key] = { ...preset[key], value: ' ' };
                }
            });

            return preset;
        },

        // the bar creeps on while the theme is saved and compiled, there is no progress to report from that
        startCreep() {
            return window.setInterval(() => {
                if (this.progress < SAVE_CREEP_LIMIT) {
                    this.progress += 1;
                }
            }, 600);
        },

        // Imports a configuration into the chosen theme and saves it straight away. Only the values of the
        // preset are sent, the theme keeps everything else it has.
        async importConfig() {
            const preset = this.activeSet;
            const theme = this.selectedTheme;

            if (!preset || !theme || this.busySet) {
                return;
            }

            this.themePickerOpen = false;
            this.busySet = preset.name;
            this.progress = 0;
            this.progressStatus = this.$tc('zen-theme-horizon-demodata.configStatus.load');
            this.stepStates = { load: 'active' };

            let creep = null;
            let failed = false;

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

                this.stepStates = { load: 'done', prepare: 'active' };
                this.progressStatus = this.$tc('zen-theme-horizon-demodata.configStatus.prepare');
                this.progress = 25;

                const processed = (await this.post(`${PRESET_API}/config-preset-processor`, this.normalizePreset(fields)))[0];
                const config = Object.fromEntries(
                    Object.entries(processed).map(([key, field]) => [
                        key,
                        { value: field?.value ?? null, isInherited: false },
                    ])
                );

                this.stepStates = { load: 'done', prepare: 'done', save: 'active' };
                this.progressStatus = this.$tc('zen-theme-horizon-demodata.configStatus.save');
                this.progress = 55;
                creep = this.startCreep();

                // themeService.updateTheme() has no way to raise the request timeout, and compiling a
                // theme with several sales channels (or child themes depending on it) can run well
                // past the admin's default 30s - called directly instead, exactly as the theme
                // manager itself does (PATCH /_action/theme/{id}?reset=1&validate=1, body {config}),
                // just with room to actually finish
                await httpClient.patch(`/_action/theme/${theme.id}`, { config }, {
                    params: { reset: true, validate: true },
                    headers: this.getBasicHeaders(),
                    timeout: 0,
                });

                this.configResult = {
                    themeId: theme.id,
                    themeName: theme.name,
                    count: Object.keys(config).length,
                };
            } catch (error) {
                failed = true;

                this.createNotificationWarning({
                    title: this.$tc('global.default.warning'),
                    message: error?.response?.data?.errors?.[0]?.detail
                        ?? this.$tc('zen-theme-horizon-demodata.messages.error.configError'),
                });
            } finally {
                window.clearInterval(creep);
            }

            if (!failed) {
                this.stepStates = { load: 'done', prepare: 'done', save: 'done' };
                this.progress = 100;
                this.progressStatus = this.$tc('zen-theme-horizon-demodata.loading.status.done');

                // let the bar reach 100 % before the result takes over
                await new Promise((resolve) => {
                    setTimeout(resolve, 600);
                });

                this.step = 3;
            }

            this.busySet = null;
        },

        // the sales channels an import can be assigned to, loaded once it is done
        async prepareAssign() {
            this.assignTargets = Object.fromEntries(this.assignOptions.map((target) => [target.key, true]));

            try {
                const { data } = await httpClient({
                    method: 'get',
                    headers: this.getBasicHeaders(),
                    url: `${API}/sales-channels`,
                    responseType: 'json',
                });

                this.salesChannels = data.salesChannels ?? [];
                this.assignChannelId = this.salesChannels[0]?.id ?? '';
            } catch (error) {
                this.salesChannels = [];
            }
        },

        setAssignTarget(key, value) {
            this.assignTargets = { ...this.assignTargets, [key]: !!value };
        },

        hasAssignSelection() {
            return this.assignOptions.some((target) => this.assignTargets[target.key]);
        },

        // Makes the imported categories the ones the chosen sales channel uses. Only on request.
        async assignToSalesChannel() {
            if (!this.activeSet || !this.assignChannelId || this.assignBusy || !this.hasAssignSelection()) {
                return;
            }

            this.assignBusy = true;

            try {
                const data = await this.post(`${API}/assign`, {
                    demo: this.activeSet.name,
                    salesChannelId: this.assignChannelId,
                    targets: this.assignTargets,
                });

                this.assignedTargets = data.assigned ?? [];
            } catch (error) {
                this.createNotificationWarning({
                    title: this.$tc('global.default.warning'),
                    message: this.$tc('zen-theme-horizon-demodata.messages.error.assignError'),
                });
            }

            this.assignBusy = false;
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

        // the requests of an import, in the order the backend needs them
        buildImportPlan(set, options) {
            const plan = [];

            if (options.categories) {
                plan.push({ option: 'categories', step: 'categories', weight: STEP_WEIGHTS.categories });
            }

            if (options.manufacturer) {
                plan.push({ option: 'manufacturer', step: 'manufacturer', weight: STEP_WEIGHTS.manufacturer });
            }

            if (options.products) {
                const total = set.counts.products.expected;

                for (let offset = 0; offset < total; offset += PRODUCT_BATCH_SIZE) {
                    const size = Math.min(PRODUCT_BATCH_SIZE, total - offset);

                    plan.push({
                        option: 'products',
                        step: 'products',
                        offset,
                        limit: PRODUCT_BATCH_SIZE,
                        weight: STEP_WEIGHTS.product * size,
                    });
                }
            }

            ['footer', 'service'].forEach((key) => {
                if (options[key]) {
                    plan.push({ option: key, step: key, weight: STEP_WEIGHTS[key] });
                }
            });

            ['home', 'categoryPage', 'productPage'].forEach((key) => {
                if (options[key]) {
                    plan.push({ option: key, step: key, weight: STEP_WEIGHTS[key] });
                }
            });

            return plan;
        },

        statusFor(option) {
            const key = ['home', 'categoryPage', 'productPage'].includes(option) ? 'pages' : option;

            return this.$tc(`zen-theme-horizon-demodata.loading.status.${key}`);
        },

        // The loading screen stays up until the result is ready, so the view goes straight from
        // loading to the result without showing the previous step in between.
        async installSet(set) {
            const options = this.selectedOptions(set);
            const plan = this.buildImportPlan(set, options);
            const totalWeight = plan.reduce((sum, item) => sum + item.weight, 0) || 1;
            const result = { categories: 0, products: 0, cmsPages: 0 };
            let doneWeight = 0;
            let failed = false;

            this.busySet = set.name;
            this.progress = 0;
            this.progressStatus = this.$tc('zen-theme-horizon-demodata.loading.status.start');
            this.stepStates = {};

            try {
                for (let index = 0; index < plan.length; index += 1) {
                    const item = plan[index];
                    const isLastOfOption = plan[index + 1]?.option !== item.option;

                    this.stepStates = { ...this.stepStates, [item.option]: 'active' };
                    this.progressStatus = this.statusFor(item.option);

                    // eslint-disable-next-line no-await-in-loop
                    const data = await this.post(`${API}/install-step`, {
                        demo: set.name,
                        step: item.step,
                        offset: item.offset,
                        limit: item.limit,
                    });

                    if (item.option === 'categories') {
                        result.categories += data.count;
                    } else if (item.option === 'products') {
                        result.products += data.count;
                    } else if (!GENERAL_AREAS.includes(item.option)) {
                        result.cmsPages += data.count;
                    }

                    doneWeight += item.weight;
                    this.progress = (doneWeight / totalWeight) * 100;

                    if (isLastOfOption) {
                        this.stepStates = { ...this.stepStates, [item.option]: 'done' };
                    }
                }
            } catch (error) {
                failed = true;

                this.createNotificationWarning({
                    title: this.$tc('global.default.warning'),
                    message: this.$tc('zen-theme-horizon-demodata.messages.error.importError'),
                });
            }

            await this.loadOverview();

            if (!failed) {
                // counts the import on the Zenit side, a failure here must not interrupt the result
                this.post(`${API}/track-import`, { demo: set.name }).catch(() => {});

                this.progress = 100;
                this.progressStatus = this.$tc('zen-theme-horizon-demodata.loading.status.done');

                // let the bar reach 100 % before the result takes over
                await new Promise((resolve) => {
                    setTimeout(resolve, 600);
                });

                this.importedOptions = options;
                this.importResult = result;
                this.assignedTargets = [];
                this.step = 3;
                this.prepareAssign();
            }

            this.busySet = null;
        },

        // the areas of a set that currently exist in the shop
        rowsFor(set) {
            const rows = this.options
                .filter((option) => !GENERAL_AREAS.includes(option.key))
                .map((option) => {
                    const present = option.page
                        ? set.counts.pageRoles[option.key]?.present ?? 0
                        : set.counts[option.key].present;

                    return {
                        key: option.key,
                        present,
                        // a page or the footer is either there or not, a count would be meaningless
                        meta: option.page ? null : `${present} ${this.$tc(`zen-theme-horizon-demodata.types.${option.key}`)}`,
                    };
                })
                .filter((row) => row.present > 0);

            // manufacturers and properties left behind without their products belong to "products"
            const leftovers = set.counts.manufacturers.present + set.counts.propertyGroups.present;

            if (leftovers > 0 && !rows.some((row) => row.key === 'products')) {
                rows.push({
                    key: 'products',
                    present: leftovers,
                    meta: [
                        `${set.counts.manufacturers.present} ${this.$tc('zen-theme-horizon-demodata.types.manufacturers')}`,
                        `${set.counts.propertyGroups.present} ${this.$tc('zen-theme-horizon-demodata.types.propertyGroups')}`,
                    ].join(' · '),
                });
            }

            return rows;
        },

        // all sets with data are listed at once; the selected one starts expanded
        openManage() {
            const current = this.importedSets.find((entry) => entry.set.name === this.activeSet?.name);

            this.manageSelection = {};
            this.manageOpenSets = { [(current ?? this.importedSets[0]).set.name]: true };
            this.confirmRemoveOpen = false;
            this.manageOpen = true;
        },

        closeManage() {
            if (this.manageBusy) {
                return;
            }

            this.confirmRemoveOpen = false;
            this.manageOpen = false;
            this.removeIssues = [];
        },

        isManageOpen(set) {
            return !!this.manageOpenSets[set.name];
        },

        toggleManageOpen(set) {
            this.manageOpenSets = { ...this.manageOpenSets, [set.name]: !this.manageOpenSets[set.name] };
        },

        isAreaSelected(set, key) {
            return !!this.manageSelection[set.name]?.[key];
        },

        setSelectedKeys(entry) {
            return entry.rows.filter((row) => this.isAreaSelected(entry.set, row.key)).map((row) => row.key);
        },

        // 'none' | 'some' | 'all', drives the checkbox in the set's header
        setSelectionState(entry) {
            const count = this.setSelectedKeys(entry).length;

            if (count === 0) {
                return 'none';
            }

            return count === entry.rows.length ? 'all' : 'some';
        },

        // what the set contains at a glance, without opening it
        setSummary(entry) {
            // the general entries have one row each, its count says more than the name
            if (entry.set.name.startsWith(FOOTER_ENTRY)) {
                return entry.rows[0].meta;
            }

            return entry.rows
                .map((row) => this.$tc(`zen-theme-horizon-demodata.options.${row.key}`))
                .join(' · ');
        },

        toggleManageArea(set, key) {
            this.manageSelection = {
                ...this.manageSelection,
                [set.name]: { ...this.manageSelection[set.name], [key]: !this.isAreaSelected(set, key) },
            };
            this.confirmRemoveOpen = false;
        },

        findManageEntry(key) {
            return this.importedGroups.flatMap((group) => group.entries).find((entry) => entry.set.name === key);
        },

        onManageToggleEntry(key) {
            this.toggleWholeSet(this.findManageEntry(key));
        },

        onManageToggleOpen(key) {
            this.toggleManageOpen(this.findManageEntry(key).set);
        },

        onManageToggleRow({ entry, row }) {
            this.toggleManageArea(this.findManageEntry(entry).set, row);
        },

        toggleWholeSet(entry) {
            const select = this.setSelectionState(entry) !== 'all';

            this.manageSelection = {
                ...this.manageSelection,
                [entry.set.name]: Object.fromEntries(entry.rows.map((row) => [row.key, select])),
            };
            this.confirmRemoveOpen = false;
        },

        closeConfirm() {
            if (!this.manageBusy) {
                this.confirmRemoveOpen = false;
            }
        },

        // one readable line for something that was kept because it is still in use, as segments so
        // the names can be shown in bold without rendering any HTML
        describeIssue(item) {
            const by = (item.by ?? []).map((entity) => {
                const key = `zen-theme-horizon-demodata.removeIssues.entities.${entity}`;

                return item.reason === 'restricted' && this.$te(key) ? this.$tc(key) : entity;
            }).join(', ');

            // the names are wrapped in control characters, so they can be told apart after translating
            const text = this.$t(`zen-theme-horizon-demodata.removeIssues.reasons.${item.reason}`, {
                name: `\u0001${item.name}\u0002`,
                by: `\u0001${by}\u0002`,
            });

            return text
                .split(/(\u0001[^\u0002]*\u0002)/)
                .filter((part) => part !== '')
                .map((part) => (part.startsWith('\u0001')
                    ? { text: part.slice(1, -1), strong: true }
                    : { text: part, strong: false }));
        },

        // called from the confirmation popup, removes everything that is ticked
        async removeSelected() {
            const jobs = this.importedSets
                .map((entry) => ({ entry, keys: this.setSelectedKeys(entry) }))
                .filter((job) => job.keys.length > 0);

            this.manageBusy = true;
            // something still in use (e.g. a category assigned as another sales channel's entry
            // point) is kept instead of failing the whole request, and reported back here
            let skippedCount = 0;
            const issues = [];
            this.removeIssues = [];

            try {
                for (const job of jobs) {
                    const isFooter = job.entry.set.name.startsWith(FOOTER_ENTRY);

                    // no options removes the whole set, leftovers included. The general entries belong to no set.
                    const everything = !isFooter && job.keys.length === job.entry.rows.length;

                    // eslint-disable-next-line no-await-in-loop
                    const data = await this.post(`${API}/remove`, {
                        demo: isFooter ? '' : job.entry.set.name,
                        options: everything
                            ? {}
                            : Object.fromEntries(job.keys.map((key) => [key, true])),
                    });

                    (data.skipped ?? []).forEach((entry) => {
                        skippedCount += entry.count ?? 0;
                        issues.push(entry);
                    });
                }

                if (skippedCount > 0) {
                    this.removeIssues = issues;
                    this.createNotificationWarning({
                        title: this.$tc('global.default.warning'),
                        message: this.$tc('zen-theme-horizon-demodata.messages.error.deletePartial'),
                    });
                } else {
                    this.createNotificationSuccess({
                        message: this.$tc('zen-theme-horizon-demodata.messages.success.deleteSuccess'),
                    });
                }
            } catch (error) {
                // the server says what it refused, e.g. which entity is still used by what
                const detail = error?.response?.data?.errors?.[0]?.detail;

                this.createNotificationWarning({
                    title: this.$tc('global.default.warning'),
                    message: detail
                        ? `${this.$tc('zen-theme-horizon-demodata.messages.error.deleteError')} ${detail}`
                        : this.$tc('zen-theme-horizon-demodata.messages.error.deleteError'),
                });
            }

            await this.loadOverview();

            this.manageBusy = false;
            this.confirmRemoveOpen = false;
            this.manageSelection = {};

            if (!this.hasImported) {
                this.manageOpen = false;
            }
        },
    },
});