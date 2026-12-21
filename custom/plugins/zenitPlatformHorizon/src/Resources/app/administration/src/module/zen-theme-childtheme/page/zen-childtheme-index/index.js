import template from './zen-childtheme-index.html.twig';
import './zen-childtheme-index.scss';

const { Component, Mixin } = Shopware;
const { Criteria } = Shopware.Data;
const httpClient = Shopware.Application.getContainer('init').httpClient;

const PLUGIN_NAME = 'zenitPlatformHorizon';
const API = '/zen/theme/horizon/child-theme';
const KNOWN_ERRORS = ['invalidName', 'invalidAuthor', 'invalidPreview', 'invalidParentTheme', 'childThemeAlreadyExists', 'somethingWentWrong'];

// stand-in for the preview of the child theme while there is no image
const PLACEHOLDER_IMAGE = `data:image/svg+xml,${encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 160 100"><rect width="160" height="100" fill="#f3f4f8"/></svg>')}`;

// shown while no theme has a preview image
const FALLBACK_IMAGE = `data:image/svg+xml,${encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 160 100"><rect width="160" height="100" fill="#d2eeed"/><rect x="24" y="22" width="112" height="14" rx="7" fill="#fff"/><rect x="24" y="46" width="52" height="32" rx="8" fill="#70bfbd"/><rect x="84" y="46" width="52" height="32" rx="8" fill="#fff"/></svg>')}`;

Component.register('zen-theme-horizon-childtheme-index', {
    template,

    inject: ['repositoryFactory', 'loginService', 'acl', 'extensionStoreActionService'],

    mixins: [Mixin.getByName('notification')],

    data() {
        return {
            plugin: {},
            themes: [],
            isLoading: false,
            // 'form', 'progress' while the child theme is created and installed, then 'done'
            step: 'form',
            progress: 0,
            progressStatus: '',
            stepStates: {},
            // created, but it could not be installed on its own
            installFailed: false,
            createdPlugin: '',
            selectedThemeId: '',
            childThemeAuthor: '',
            childThemeName: '',
            // the name error, shown once typing has paused
            shownNameError: '',
            createdName: '',
            // optional own preview image, without it the child theme keeps the one of the parent
            previewMedia: null,
            mediaModalIsOpen: false,
        };
    },

    computed: {
        pluginRepository() {
            return this.repositoryFactory.create('plugin');
        },

        themeRepository() {
            return this.repositoryFactory.create('theme');
        },

        canCreate() {
            return this.acl.can('theme.creator');
        },

        // the theme this plugin ships, the only one a child theme can be made of here
        baseThemes() {
            return this.themes.filter((theme) => !theme.parentThemeId && theme.technicalName === PLUGIN_NAME);
        },

        // the only parent there is, picked on load
        parentTheme() {
            return this.baseThemes.find((theme) => theme.id === this.selectedThemeId) ?? null;
        },

        mediaRepository() {
            return this.repositoryFactory.create('media');
        },

        uploadTag() {
            return 'zen-childtheme-preview';
        },

        placeholderImage() {
            return PLACEHOLDER_IMAGE;
        },

        percent() {
            return Math.min(100, Math.max(0, Math.round(this.progress)));
        },

        // the picture of the parent while it is made, the one of the child theme once it exists
        previewImage() {
            const parent = this.baseThemes.find((theme) => theme.id === this.selectedThemeId);

            return this.previewMedia?.url || parent?.previewMedia?.url || FALLBACK_IMAGE;
        },

        resultImage() {
            const child = this.themes.find((theme) => this.createdPlugin !== '' && theme.technicalName === this.createdPlugin);

            return child?.previewMedia?.url || this.previewImage;
        },

        loadingChips() {
            return ['create', 'register', 'install', 'activate'].map((key) => ({
                key,
                label: this.$tc(`zen-theme-horizon-childtheme.progress.steps.${key}`),
                state: this.stepStates[key] || 'pending',
            }));
        },

        doneChips() {
            const keys = this.installFailed ? ['create'] : ['create', 'install', 'activate'];

            return keys.map((key) => ({
                key,
                label: this.$tc(`zen-theme-horizon-childtheme.done.chips.${key}`),
                state: 'done',
            }));
        },

        // the key of the message in "zen-theme-horizon-childtheme.form.error", the same rules as the server's
        nameError() {
            const name = this.childThemeName;

            if (name === '') {
                return '';
            }

            if (name.length < 3) {
                return 'nameTooShort';
            }

            if (!/^[a-zA-Z0-9 ]+$/.test(name)) {
                return 'nameWrongFormat';
            }

            if (name.startsWith(' ')) {
                return 'nameNoOpeningSpace';
            }

            return /^[A-Z]/.test(name) ? '' : 'nameNoCapital';
        },

        isFormValid() {
            return !!this.selectedThemeId
                && this.childThemeName !== ''
                && this.nameError === ''
                && this.childThemeAuthor.trim() !== '';
        },
    },

    watch: {
        nameError(error) {
            if (error === '') {
                this.shownNameError = '';

                return;
            }

            this.showNameError();
        },
    },

    created() {
        this.showNameError = Shopware.Utils.debounce(() => {
            this.shownNameError = this.nameError;
        }, 600);

        this.loadPlugin();
        this.loadThemes();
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

        async loadThemes() {
            this.isLoading = true;

            try {
                const criteria = new Criteria(1, 500);
                criteria.addAssociation('previewMedia');
                criteria.addSorting(Criteria.sort('name', 'ASC'));

                this.themes = [...await this.themeRepository.search(criteria, Shopware.Context.api)];

                if (!this.baseThemes.some((theme) => theme.id === this.selectedThemeId)) {
                    this.selectedThemeId = this.baseThemes[0]?.id ?? '';
                }
            } catch (error) {
                this.themes = [];
                this.selectedThemeId = '';
            } finally {
                this.isLoading = false;
            }
        },

        // one part of the work: the bar creeps on while it runs, there is no progress to report from it
        async runStep(key, from, to, action) {
            this.stepStates = { ...this.stepStates, [key]: 'active' };
            this.progressStatus = this.$tc(`zen-theme-horizon-childtheme.progress.status.${key}`);
            this.progress = from;

            const creep = window.setInterval(() => {
                if (this.progress < to - 4) {
                    this.progress += 1;
                }
            }, 700);

            try {
                await action();
            } finally {
                window.clearInterval(creep);
            }

            this.stepStates = { ...this.stepStates, [key]: 'done' };
            this.progress = to;
        },

        // Creates the plugin, then installs and activates it the way the extension manager does
        async createChildTheme() {
            if (!this.isFormValid || this.step !== 'form' || !this.canCreate) {
                return;
            }

            this.step = 'progress';
            this.stepStates = {};
            this.installFailed = false;
            this.createdName = this.childThemeName;

            try {
                await this.runStep('create', 0, 20, async () => {
                    const { data } = await httpClient.post(`${API}/generate`, {
                        themeId: this.selectedThemeId,
                        childThemeName: this.childThemeName,
                        childThemeAuthor: this.childThemeAuthor.trim(),
                        previewMediaId: this.previewMedia?.id ?? null,
                    }, { headers: this.getBasicHeaders() });

                    this.createdPlugin = data.plugin;
                });
            } catch (error) {
                const key = error?.response?.data?.error;

                this.step = 'form';

                this.createNotificationError({
                    title: this.$t('global.default.error'),
                    message: this.$t(
                        `zen-theme-horizon-childtheme.messages.error.${KNOWN_ERRORS.includes(key) ? key : 'somethingWentWrong'}`,
                        { name: this.childThemeName },
                    ),
                });

                return;
            }

            try {
                await this.runStep('register', 20, 35, () => this.extensionStoreActionService.refresh());
                await this.runStep('install', 35, 65, () => this.extensionStoreActionService.installExtension(this.createdPlugin, 'plugin'));
                await this.runStep('activate', 65, 95, () => this.extensionStoreActionService.activateExtension(this.createdPlugin, 'plugin'));
            } catch (error) {
                this.installFailed = true;

                this.createNotificationWarning({
                    title: this.$t('global.default.warning'),
                    message: this.$t('zen-theme-horizon-childtheme.messages.error.installFailed', { name: this.createdName }),
                });
            }

            this.progress = 100;
            this.progressStatus = this.$tc('zen-theme-horizon-childtheme.progress.status.done');

            // the theme exists now, with its own preview image
            await this.loadThemes();

            // let the bar reach 100 % before the result takes over
            await new Promise((resolve) => {
                setTimeout(resolve, 600);
            });

            this.step = 'done';
        },

        async onPreviewUploaded({ targetId }) {
            this.previewMedia = await this.mediaRepository.get(targetId);
        },

        onPreviewSelected(media) {
            this.previewMedia = media[0] ?? null;
        },

        onPreviewRemove() {
            this.previewMedia = null;
        },

        openExtensions() {
            this.$router.push({ name: 'sw.extension.my-extensions.listing.theme' });
        },

        openWizard() {
            const child = this.themes.find((theme) => this.createdPlugin !== '' && theme.technicalName === this.createdPlugin);

            this.$router.push({ name: 'zen.theme.horizon.wizard.index', query: child ? { themeId: child.id } : {} });
        },

        openConfig() {
            const child = this.themes.find((theme) => this.createdPlugin !== '' && theme.technicalName === this.createdPlugin);

            if (!child) {
                this.openExtensions();

                return;
            }

            this.$router.push({ name: 'sw.theme.manager.detail', params: { id: child.id } });
        },
    },
});
