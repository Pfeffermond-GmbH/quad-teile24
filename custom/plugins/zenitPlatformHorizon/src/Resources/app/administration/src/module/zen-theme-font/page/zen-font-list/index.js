import template from './zen-font-list.html.twig';
import './zen-font-list.scss';
import { FONT_FALLBACKS } from '../../helper/zen-font.helper';

const { Component, Mixin } = Shopware;
const httpClient = Shopware.Application.getContainer('init').httpClient;

/**
 * Font management: every subfolder of the media folder "Fonts" is one font,
 * the fonts are chosen in the theme configuration
 */
Component.register('zen-theme-horizon-font-list', {
    template,

    inject: ['repositoryFactory', 'acl', 'loginService'],

    mixins: [Mixin.getByName('notification')],

    data() {
        return {
            reloadKey: 0,
            showCreateModal: false,
            showGoogleImportModal: false,
            newFontName: '',
            newFontSystem: false,
            newFontFallback: 'sans-serif',
            createError: null,
            fontToDelete: null,
        };
    },

    metaInfo() {
        return {
            title: this.$createTitle(),
        };
    },

    computed: {
        mediaFolderRepository() {
            return this.repositoryFactory.create('media_folder');
        },

        mediaRepository() {
            return this.repositoryFactory.create('media');
        },

        fallbackOptions() {
            return FONT_FALLBACKS.map((value) => ({
                value,
                label: this.$t(`zen-theme-horizon-font.detail.fallbackOptions.${value}`),
            }));
        },
    },

    methods: {
        onOpenCreate() {
            this.newFontName = '';
            this.newFontSystem = false;
            this.newFontFallback = 'sans-serif';
            this.createError = null;
            this.showCreateModal = true;
        },

        async onCreate() {
            const name = this.newFontName.trim();

            if (!name) {
                return;
            }

            let folderId;

            try {
                const response = await httpClient.post('/zen/theme/horizon/font/create', {
                    name,
                    system: this.newFontSystem,
                    fallback: this.newFontFallback,
                }, {
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${this.loginService.getToken()}`,
                        'Content-Type': 'application/json',
                    },
                });

                folderId = response.data.folderId;
            } catch (exception) {
                const code = exception?.response?.data?.errors?.[0]?.code;
                this.createError = this.$t(code === 'ZEN_FONT__FONT_EXISTS'
                    ? 'zen-theme-horizon-font.list.errorFontExists'
                    : 'zen-theme-horizon-font.list.errorCreate');

                return;
            }

            this.showCreateModal = false;

            if (this.newFontSystem) {
                this.reloadKey += 1;

                return;
            }

            this.$router.push({ name: 'zen.theme.horizon.font.detail', params: { id: folderId } });
        },

        onGoogleImported(folderId) {
            this.showGoogleImportModal = false;
            this.$router.push({ name: 'zen.theme.horizon.font.detail', params: { id: folderId } });
        },

        async onConfirmDelete() {
            const font = this.fontToDelete;
            this.fontToDelete = null;

            try {
                // deleting a media folder only detaches its files, the font files are removed explicitly
                const mediaIds = font.media ? font.media.getIds() : [];

                if (mediaIds.length) {
                    await this.mediaRepository.syncDeleted(mediaIds);
                }

                await this.mediaFolderRepository.delete(font.id);
            } catch {
                this.createNotificationError({ message: this.$t('zen-theme-horizon-font.list.errorDelete') });
            }

            this.reloadKey += 1;
        },
    },
});
