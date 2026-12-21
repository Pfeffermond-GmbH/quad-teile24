import template from './zen-font-detail.html.twig';
import './zen-font-detail.scss';
import {
    FALLBACK_CUSTOM_FIELD,
    FONT_EXTENSIONS,
    FONT_FALLBACKS,
    FONT_MIME_TYPES_BY_EXTENSION,
    FONT_WEIGHTS,
    SYSTEM_CUSTOM_FIELD,
    buildFontFileName,
    parseFontFileName,
    registerPreviewFont,
    unregisterPreviewFont,
} from '../../helper/zen-font.helper';

const { Component, Mixin } = Shopware;
const { Criteria } = Shopware.Data;

/**
 * Weight and style of a font file are stored in its file name only, changing them renames the file.
 */
Component.register('zen-theme-horizon-font-detail', {
    template,

    inject: ['repositoryFactory', 'acl', 'mediaService'],

    mixins: [Mixin.getByName('notification')],

    shortcuts: {
        'SYSTEMKEY+S': {
            active() {
                return this.canEdit;
            },
            method: 'onSave',
        },
        ESCAPE: 'onCancel',
    },

    data() {
        return {
            folder: null,
            fileStyles: {},
            isLoading: false,
            isSaveSuccessful: false,
            previewFamily: null,
            previewFaces: [],
            previewText: '',
            fileToDelete: null,
        };
    },

    metaInfo() {
        return {
            title: this.$createTitle(this.folder?.name),
        };
    },

    computed: {
        mediaFolderRepository() {
            return this.repositoryFactory.create('media_folder');
        },

        mediaRepository() {
            return this.repositoryFactory.create('media');
        },

        canEdit() {
            return this.acl.can('media.editor');
        },

        isSystemFont() {
            return !!this.folder?.customFields?.[SYSTEM_CUSTOM_FIELD];
        },

        uploadTag() {
            return `zen-font-${this.$route.params.id}`;
        },

        extensionAccept() {
            return FONT_EXTENSIONS.join(', ');
        },

        mimeTypesByExtension() {
            return FONT_MIME_TYPES_BY_EXTENSION;
        },

        weightOptions() {
            return FONT_WEIGHTS.map((value) => ({ value, label: this.$t(`zen-theme-horizon-font.detail.weightOptions.${value}`) }));
        },

        fallbackOptions() {
            return FONT_FALLBACKS.map((value) => ({ value, label: this.$t(`zen-theme-horizon-font.detail.fallbackOptions.${value}`) }));
        },

        fallback: {
            get() {
                return this.folder?.customFields?.[FALLBACK_CUSTOM_FIELD] ?? 'sans-serif';
            },
            set(value) {
                this.folder.customFields = { ...(this.folder.customFields ?? {}), [FALLBACK_CUSTOM_FIELD]: value };
            },
        },

        styleOptions() {
            return ['normal', 'italic'].map((value) => ({ value, label: this.$t(`zen-theme-horizon-font.detail.styleOptions.${value}`) }));
        },

        files() {
            if (!this.folder?.media) {
                return [];
            }

            return [...this.folder.media]
                .filter((media) => this.fileStyles[media.id])
                .sort((a, b) => {
                    const styleA = this.fileStyles[a.id];
                    const styleB = this.fileStyles[b.id];

                    return styleA.weight - styleB.weight
                        || styleA.style.localeCompare(styleB.style)
                        || (styleA.subset ?? '').localeCompare(styleB.subset ?? '')
                        || FONT_EXTENSIONS.indexOf(a.fileExtension) - FONT_EXTENSIONS.indexOf(b.fileExtension);
                });
        },

        previewFacesList() {
            const faces = {};

            // variable fonts are previewed in every hundred of their weight range
            Object.values(this.fileStyles).forEach(({ weight, weightMax, style }) => {
                for (let current = weight; current <= weightMax; current += 100) {
                    faces[`${current}-${style}`] = { weight: current, style };
                }
            });

            return Object.values(faces).sort((a, b) => a.weight - b.weight || a.style.localeCompare(b.style));
        },
    },

    watch: {
        fileStyles: {
            handler() {
                this.updatePreview();
            },
            deep: true,
        },
    },

    created() {
        this.previewText = this.$t('zen-theme-horizon-font.general.previewText');
        this.loadFolder();
    },

    beforeUnmount() {
        unregisterPreviewFont(this.previewFaces);
    },

    methods: {
        loadFolder(keepChanges = false) {
            const criteria = new Criteria(1, 1);
            criteria.addAssociation('media');

            this.isLoading = true;

            return this.mediaFolderRepository.get(this.$route.params.id, Shopware.Context.api, criteria).then((folder) => {
                const fileStyles = {};

                folder.media.forEach((media) => {
                    if (FONT_EXTENSIONS.includes(media.fileExtension)) {
                        fileStyles[media.id] = keepChanges && this.fileStyles[media.id]
                            ? this.fileStyles[media.id]
                            : { ...parseFontFileName(media.fileName), subset: media.customFields?.zen_font_subset ?? null };
                    }
                });

                this.folder = folder;
                this.fileStyles = fileStyles;
            }).catch(() => {
                this.createNotificationError({ message: this.$t('zen-theme-horizon-font.detail.errorLoad') });
            }).finally(() => {
                this.isLoading = false;
            });
        },

        updatePreview() {
            unregisterPreviewFont(this.previewFaces);

            if (!this.folder) {
                return;
            }

            const preview = registerPreviewFont(this.folder, this.fileStyles);
            this.previewFamily = preview.family;
            this.previewFaces = preview.faces;
        },

        getPreviewStyle(face) {
            return {
                fontFamily: `'${this.previewFamily}', sans-serif`,
                fontWeight: face.weight,
                fontStyle: face.style,
            };
        },

        isChanged(media) {
            const parsed = parseFontFileName(media.fileName);
            const current = this.fileStyles[media.id];

            return parsed.weight !== current.weight || parsed.style !== current.style;
        },

        async renameFile(media) {
            const baseName = buildFontFileName(this.folder.name, this.fileStyles[media.id]);

            // file names are unique across all media, a counter is appended on collision
            for (let attempt = 1; attempt <= 20; attempt += 1) {
                try {
                    // eslint-disable-next-line no-await-in-loop
                    await this.mediaService.renameMedia(media.id, attempt === 1 ? baseName : `${baseName}-${attempt}`);

                    return;
                } catch (exception) {
                    if (exception?.response?.data?.errors?.[0]?.code !== 'CONTENT__MEDIA_DUPLICATED_FILE_NAME') {
                        throw exception;
                    }
                }
            }
        },

        async onSave() {
            this.isLoading = true;
            this.isSaveSuccessful = false;

            try {
                await this.mediaFolderRepository.save(this.folder);

                for (const media of this.files.filter((file) => this.isChanged(file))) {
                    // eslint-disable-next-line no-await-in-loop
                    await this.renameFile(media);
                }

                this.isSaveSuccessful = true;
            } catch {
                this.createNotificationError({ message: this.$t('zen-theme-horizon-font.detail.errorSave') });
            }

            await this.loadFolder();
        },

        saveFinish() {
            this.isSaveSuccessful = false;
        },

        onCancel() {
            this.$router.push({ name: 'zen.theme.horizon.font.index' });
        },

        onUploadFinish() {
            return this.loadFolder(true);
        },

        onUploadFail() {
            this.createNotificationError({ message: this.$t('zen-theme-horizon-font.detail.errorUpload') });
        },

        async onConfirmDelete() {
            const media = this.fileToDelete;
            this.fileToDelete = null;

            await this.mediaRepository.delete(media.id);
            await this.loadFolder(true);
        },
    },
});
