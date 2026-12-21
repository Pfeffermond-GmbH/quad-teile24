import template from './zen-backup-index.html.twig';
import './zen-backup-index.scss';

const { Component, Mixin } = Shopware;
const { Criteria } = Shopware.Data;
const httpClient = Shopware.Application.getContainer('init').httpClient;

const PLUGIN_NAME = 'zenitPlatformHorizon';
const EXPORT_IAP_IDENTIFIER = 'zenitPlatformThemeUtilitiesConfigurationExport';

const API = '/zen/theme/horizon/backup';
// the theme's id in the file name tells which theme a backup belongs to
const FILE_PREFIX = 'zen-backup_';
const AUTO_SUFFIX = '_auto';

Component.register('zen-theme-horizon-backup-index', {
    template,

    inject: ['repositoryFactory', 'loginService', 'themeService', 'acl'],

    mixins: [Mixin.getByName('notification')],

    data() {
        return {
            themeName: 'horizon',
            plugin: {},
            themes: [],
            selectedThemeId: '',
            // field definitions (with their type) and the values of the chosen theme
            themeConfig: {},
            currentThemeConfig: {},
            isLoading: false,

            backupFolderId: null,
            backups: [],
            backupsLoading: false,

            backupName: '',
            backupNote: '',
            includeMedia: true,
            createLoading: false,

            fileInputKey: 0,
            uploadLoading: false,

            applyTarget: null,
            applyThemeId: '',
            applyLoading: false,
            deleteTarget: null,
            deleteLoading: false,
            downloadingId: null,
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

        mediaFolderRepository() {
            return this.repositoryFactory.create('media_folder');
        },

        isDownloadFeatureActive() {
            return Shopware.InAppPurchase.isActive(PLUGIN_NAME, EXPORT_IAP_IDENTIFIER);
        },

        canEdit() {
            return this.acl.can('theme.editor');
        },

        isBusy() {
            return this.isLoading || this.createLoading || this.uploadLoading || this.applyLoading || this.deleteLoading;
        },
    },

    watch: {
        selectedThemeId() {
            this.loadConfig();
        },
    },

    created() {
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

        // Zenit themes and their duplicates, which carry no technical name of their own
        async loadThemes() {
            this.isLoading = true;

            try {
                const criteria = new Criteria(1, 500);
                criteria.addAssociation('previewMedia');
                criteria.addAssociation('salesChannels');
                criteria.addSorting(Criteria.sort('name', 'ASC'));

                const result = [...await this.themeRepository.search(criteria, Shopware.Context.api)];
                const byId = new Map(result.map((theme) => [theme.id, theme]));

                // a theme counts as installed once its plugin is, duplicates have none and follow the theme's flag
                const pluginCriteria = new Criteria(1, 500);
                pluginCriteria.addFilter(Criteria.not('AND', [Criteria.equals('installedAt', null)]));

                const installedNames = new Set(
                    [...await this.pluginRepository.search(pluginCriteria, Shopware.Context.api)].map((plugin) => plugin.name),
                );
                const isInstalled = (theme) => (theme.technicalName
                    ? theme.technicalName === PLUGIN_NAME || installedNames.has(theme.technicalName)
                    : theme.active);

                // the theme of this plugin and everything made of it, through installed themes only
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

                // the children first, their parent at the end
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
                this.selectedThemeId = this.themes.find((theme) => theme.id === requested)?.id ?? this.themes[0]?.id ?? '';

                await this.loadBackups();
            } catch (error) {
                this.themes = [];
                this.selectedThemeId = '';
            } finally {
                this.isLoading = false;
            }
        },

        async loadConfig() {
            const themeId = this.selectedThemeId;

            this.themeConfig = {};
            this.currentThemeConfig = {};

            if (!themeId) {
                return;
            }

            this.isLoading = true;

            try {
                const config = await this.themeService.getConfiguration(themeId);

                if (themeId !== this.selectedThemeId) {
                    return;
                }

                this.themeConfig = config.fields;
                this.currentThemeConfig = config.currentFields;
            } catch (error) {
                this.createNotificationError({
                    title: this.$t('global.default.error'),
                    message: this.$t('zen-theme-horizon-backup.messages.loadError'),
                });
            } finally {
                this.isLoading = false;
            }
        },

        // the backups live in the Theme Media folder
        async findBackupFolderId() {
            if (this.backupFolderId) {
                return this.backupFolderId;
            }

            const criteria = new Criteria(1, 1);
            criteria.addFilter(Criteria.equals('defaultFolder.entity', 'theme'));

            const result = await this.mediaFolderRepository.searchIds(criteria, Shopware.Context.api);

            this.backupFolderId = result.data[0] ?? null;

            return this.backupFolderId;
        },

        // Private media are hidden from every search of the admin, so the list comes from our own route
        async loadBackups() {
            this.backupsLoading = true;

            try {
                const response = await httpClient.get(`${API}/list`, {
                    headers: this.getBasicHeaders(),
                });
                const themeIds = new Set(this.themes.map((theme) => theme.id));

                this.backups = (response.data.backups ?? []).filter((backup) => themeIds.has(backup.themeId));
            } catch (error) {
                this.backups = [];

                this.createNotificationError({
                    title: this.$t('global.default.error'),
                    message: this.$t('zen-theme-horizon-backup.messages.listError'),
                });
            } finally {
                this.backupsLoading = false;
            }
        },

        isAutoBackup(backup) {
            return backup.fileName?.endsWith(AUTO_SUFFIX) ?? false;
        },

        backupTitle(backup) {
            return backup.title || this.formatDate(backup.createdAt) || backup.fileName;
        },

        formatDate(value) {
            return value ? new Date(value).toLocaleString(Shopware.Store.get('session').currentLocale) : '';
        },

        sourceName(backup) {
            return this.themes.find((theme) => theme.id === backup.themeId)?.name ?? '';
        },

        timestamp() {
            const pad = (value) => String(value).padStart(2, '0');
            const now = new Date();

            return `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}${pad(now.getHours())}${pad(now.getMinutes())}${pad(now.getSeconds())}`;
        },

        onPurchaseDownloadFeature() {
            Shopware.Store.get('inAppPurchaseCheckout').request({ identifier: EXPORT_IAP_IDENTIFIER }, PLUGIN_NAME);
        },

        // currentThemeConfig only holds { value, isInherited }, the field 'type' lives in themeConfig
        getExportConfigFields(includeMedia) {
            const exportFields = {};

            Object.keys(this.currentThemeConfig).forEach((key) => {
                const themeField = this.themeConfig[key];

                if (!themeField || typeof themeField.type === 'undefined' || themeField.type === null) {
                    return;
                }

                if (themeField.type === 'media' && !includeMedia) {
                    return;
                }

                const currentField = this.currentThemeConfig[key];

                // inherited fields only carry 'value: null', the effective value is the (inherited) themeConfig value
                const value = currentField.isInherited
                    ? themeField.value
                    : currentField.value;

                exportFields[key] = {
                    type: themeField.type,
                    value,
                };
            });

            return exportFields;
        },

        async buildConfigZip(includeMedia) {
            const response = await httpClient({
                method: 'post',
                headers: this.getBasicHeaders(),
                url: '/zen/theme/' + this.themeName + '/config-export',
                responseType: 'blob',
                data: this.getExportConfigFields(includeMedia),
            });

            return new Blob([response.data], { type: 'application/zip' });
        },

        // The zip lives in a private media, the theme configuration must not be reachable by its url
        async storeBackup(zip, { title, note = '', auto = false, themeId = this.selectedThemeId }) {
            const folderId = await this.findBackupFolderId();

            if (!folderId) {
                throw new Error('The Theme Media folder was not found.');
            }

            const media = this.mediaRepository.create(Shopware.Context.api);
            media.mediaFolderId = folderId;
            media.private = true;
            media.title = title;
            media.alt = note;

            await this.mediaRepository.save(media, Shopware.Context.api);

            const fileName = FILE_PREFIX + themeId + '_' + this.timestamp() + (auto ? AUTO_SUFFIX : '');

            try {
                await httpClient.post(`${API}/${media.id}/upload`, zip, {
                    headers: { ...this.getBasicHeaders(), 'Content-Type': 'application/zip' },
                    params: { extension: 'zip', fileName },
                });
            } catch (error) {
                await this.mediaRepository.delete(media.id, Shopware.Context.api);

                throw error;
            }

            return media.id;
        },

        async createBackup() {
            if (!this.selectedThemeId || this.isBusy) {
                return;
            }

            this.createLoading = true;

            try {
                const zip = await this.buildConfigZip(this.includeMedia);

                await this.storeBackup(zip, {
                    title: this.backupName.trim() || this.formatDate(new Date()),
                    note: this.backupNote.trim(),
                });

                this.backupName = '';
                this.backupNote = '';

                this.createNotificationSuccess({
                    title: this.$t('global.default.success'),
                    message: this.$t('zen-theme-horizon-backup.messages.createSuccess'),
                });

                await this.loadBackups();
            } catch (error) {
                this.createNotificationError({
                    title: this.$t('global.default.error'),
                    message: this.$t('zen-theme-horizon-backup.messages.createError'),
                });
            } finally {
                this.createLoading = false;
            }
        },

        async onUploadFileSelected(file) {
            if (!file) {
                return;
            }

            await this.uploadBackup(file);

            // a new key resets the file input for the next file
            this.fileInputKey += 1;
        },

        // A file from another shop joins the list, it is only applied on request
        async uploadBackup(file) {
            if (!this.selectedThemeId || this.isBusy) {
                return;
            }

            if (!file.name.toLowerCase().endsWith('.zip')) {
                this.createNotificationError({
                    title: this.$t('global.default.error'),
                    message: this.$t('zen-theme-horizon-backup.messages.uploadInvalid'),
                });

                return;
            }

            this.uploadLoading = true;

            try {
                await this.storeBackup(file, { title: file.name.replace(/\.zip$/i, '') });

                this.createNotificationSuccess({
                    title: this.$t('global.default.success'),
                    message: this.$t('zen-theme-horizon-backup.messages.uploadSuccess'),
                });

                await this.loadBackups();
            } catch (error) {
                this.createNotificationError({
                    title: this.$t('global.default.error'),
                    message: this.$t('zen-theme-horizon-backup.messages.uploadError'),
                });
            } finally {
                this.uploadLoading = false;
            }
        },

        async fetchBackupFile(backup) {
            const response = await httpClient.get(`${API}/${backup.id}/download`, {
                headers: this.getBasicHeaders(),
                responseType: 'blob',
            });

            return new Blob([response.data], { type: 'application/zip' });
        },

        async downloadBackup(backup) {
            if (this.downloadingId) {
                return;
            }

            this.downloadingId = backup.id;

            try {
                const url = window.URL.createObjectURL(await this.fetchBackupFile(backup));
                const link = document.createElement('a');

                link.href = url;
                link.download = `${backup.fileName}.zip`;
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
                window.URL.revokeObjectURL(url);
            } catch (error) {
                this.createNotificationError({
                    title: this.$t('global.default.error'),
                    message: this.$t('zen-theme-horizon-backup.messages.downloadError'),
                });
            } finally {
                this.downloadingId = null;
            }
        },

        isValidField(key) {
            const themeField = this.themeConfig[key];

            return !!themeField && typeof themeField.type !== 'undefined' && themeField.type !== null;
        },

        // The theme's own values plus those of the backup, without fields the theme does not know (anymore)
        mergePreset(existing, preset) {
            const config = {};

            Object.entries(existing).forEach(([key, value]) => {
                if (this.isValidField(key)) {
                    config[key] = value;
                }
            });

            Object.entries(preset).forEach(([key, field]) => {
                if (this.isValidField(key)) {
                    config[key] = { value: field?.value ?? null, isInherited: false };
                }
            });

            return config;
        },

        openApplyModal(backup) {
            this.applyThemeId = this.themes.some((theme) => theme.id === backup.themeId) ? backup.themeId : this.selectedThemeId;
            this.applyTarget = backup;
        },

        closeApplyModal() {
            if (!this.applyLoading) {
                this.applyTarget = null;
            }
        },

        // Saves the current state as a backup first, then applies the chosen one. It is saved straight away,
        // like the theme manager does (PATCH /_action/theme/{id}?reset=1&validate=1); called directly because
        // updateTheme() cannot raise the timeout and a compile can take long.
        async applyBackup() {
            const backup = this.applyTarget;
            const themeId = this.applyThemeId;

            if (!backup || !themeId) {
                return;
            }

            this.applyLoading = true;

            try {
                // the fields of the chosen theme, the create form's theme is loaded again afterwards
                const targetConfig = await this.themeService.getConfiguration(themeId);

                this.themeConfig = targetConfig.fields;
                this.currentThemeConfig = targetConfig.currentFields;

                await this.storeBackup(await this.buildConfigZip(true), {
                    title: this.$t('zen-theme-horizon-backup.list.autoTitle', { date: this.formatDate(new Date()) }),
                    auto: true,
                    themeId,
                });

                const formData = new FormData();
                formData.append('file', await this.fetchBackupFile(backup), `${backup.fileName}.zip`);

                const response = await httpClient({
                    method: 'post',
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${this.loginService.getToken()}`,
                    },
                    url: '/zen/theme/' + this.themeName + '/config-import',
                    responseType: 'json',
                    data: formData,
                });

                const theme = await this.themeRepository.get(themeId, Shopware.Context.api);
                const config = this.mergePreset(theme.configValues ?? {}, response.data[0] ?? {});

                await httpClient.patch(`/_action/theme/${theme.id}`, { config }, {
                    params: { reset: true, validate: true },
                    headers: this.getBasicHeaders(),
                    timeout: 0,
                });

                this.createNotificationSuccess({
                    title: this.$t('global.default.success'),
                    message: this.$t('zen-theme-horizon-backup.messages.applySuccess'),
                });

                this.applyTarget = null;
            } catch (error) {
                this.createNotificationError({
                    title: this.$t('global.default.error'),
                    message: error?.response?.data?.errors?.[0]?.detail
                        ?? this.$t('zen-theme-horizon-backup.messages.applyError'),
                });
            } finally {
                this.applyLoading = false;
                await this.loadConfig();
                await this.loadBackups();
            }
        },

        openDeleteModal(backup) {
            this.deleteTarget = backup;
        },

        closeDeleteModal() {
            if (!this.deleteLoading) {
                this.deleteTarget = null;
            }
        },

        async deleteBackup() {
            const backup = this.deleteTarget;

            if (!backup) {
                return;
            }

            this.deleteLoading = true;

            try {
                await httpClient.delete(`${API}/${backup.id}`, { headers: this.getBasicHeaders() });

                this.deleteTarget = null;
            } catch (error) {
                this.createNotificationError({
                    title: this.$t('global.default.error'),
                    message: this.$t('zen-theme-horizon-backup.messages.deleteError'),
                });
            } finally {
                this.deleteLoading = false;
                await this.loadBackups();
            }
        },
    },
});
