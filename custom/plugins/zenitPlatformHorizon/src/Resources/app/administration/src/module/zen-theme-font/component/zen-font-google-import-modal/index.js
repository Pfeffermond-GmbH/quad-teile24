import template from './zen-font-google-import-modal.html.twig';
import './zen-font-google-import-modal.scss';

const { Component } = Shopware;
const httpClient = Shopware.Application.getContainer('init').httpClient;

Component.register('zen-theme-horizon-font-google-import-modal', {
    template,

    inject: ['loginService'],

    emits: ['modal-close', 'imported'],

    data() {
        return {
            family: '',
            isLoading: false,
            errorMessage: null,
            previewFamily: null,
            previewState: null,
        };
    },

    watch: {
        family() {
            this.previewState = null;
        },
    },

    beforeUnmount() {
        this.previewLink?.remove();
    },

    methods: {
        // loaded on request only, the admin user's browser connects to Google Fonts for the preview
        onLoadPreview() {
            const family = this.family.trim();

            if (!family) {
                return;
            }

            this.previewLink?.remove();
            this.previewFamily = family;
            this.previewState = 'loading';

            const link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = `https://fonts.googleapis.com/css2?family=${encodeURIComponent(family).replace(/%20/g, '+')}&display=swap`;

            // Google answers an unknown font with an error, which fires the error event of the link
            link.addEventListener('load', () => {
                document.fonts.load(`16px "${family}"`).finally(() => {
                    if (this.previewLink === link) {
                        this.previewState = 'ready';
                    }
                });
            });
            link.addEventListener('error', () => {
                if (this.previewLink === link) {
                    this.previewState = 'notFound';
                }
            });

            this.previewLink = link;
            document.head.appendChild(link);
        },

        onImport() {
            if (!this.family.trim() || this.isLoading) {
                return Promise.resolve();
            }

            this.isLoading = true;
            this.errorMessage = null;

            return httpClient.post('/zen/theme/horizon/font/google-import', { family: this.family.trim() }, {
                headers: {
                    Accept: 'application/json',
                    Authorization: `Bearer ${this.loginService.getToken()}`,
                    'Content-Type': 'application/json',
                },
            }).then((response) => {
                this.$emit('imported', response.data.folderId);
            }).catch((exception) => {
                const error = exception?.response?.data?.errors?.[0];
                const key = `zen-theme-horizon-font.googleImport.errors.${error?.code}`;

                this.errorMessage = this.$te(key)
                    ? this.$t(key, { family: this.family.trim() })
                    : (error?.detail ?? this.$t('zen-theme-horizon-font.googleImport.errors.generic'));
            }).finally(() => {
                this.isLoading = false;
            });
        },
    },
});
