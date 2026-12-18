import template from './sw-theme-manager-list.html.twig';
import './sw-theme-manager-list.scss';

const httpClient = Shopware.Application.getContainer('init').httpClient;

const { Component } = Shopware;

Component.override('sw-theme-manager-list', {
    template,

    inject: ['loginService', 'acl'],

    data() {
        return {
            showChildThemeGenerateModal: false,
            childThemeAuthor: '',
            childThemeName: '',
            isChildThemeNameValid: false,
            isChildThemeAuthorValid: false,
            selectedTheme: null,
            showErrorNameToShort: false,
            showErrorNameWrongFormat: false,
            showErrorNameNoCapital: false,
            showErrorNameNoOpeningSpace: false,
            isLoading: false,
        };
    },

    methods: {
        onChildThemeGenerate(theme) {
            if (!this.acl.can('theme.creator')) {
                return;
            }

            this.selectedTheme = theme;
            this.showChildThemeGenerateModal = true;
        },

        onCloseChildThemeGenerateModal() {
            this.showChildThemeGenerateModal = false;
            this.selectedTheme = null;
            this.childThemeName = '';
        },

        onConfirmChildThemeGenerateConfirm() {
            this.childThemeGenerate();
        },

        async childThemeGenerate() {
            let data = {
                themeId: this.selectedTheme.id,
                childThemeName: this.childThemeName,
                childThemeAuthor: this.childThemeAuthor,
            };

            try {
                this.isLoading = true;
                const response = await httpClient({
                    method: 'post',
                    headers: this.getBasicHeaders(),
                    url: '/zen/childtheme/generate',
                    responseType: 'json',
                    data: data,
                });

                this.isLoading = false;

                this.showChildThemeGenerateModal = false;

                if (response.data && response.data.error) {
                    this.createNotificationError({
                        title: this.$tc('global.default.error'),
                        message: this.$tc(
                            `zen-childtheme-generator.messages.error.${response.data.error}`
                        ).replace(/%childThemeName%/g, this.childThemeName),
                    });
                    return;
                }

                this.$router.push({
                    name: 'sw.extension.my-extensions.listing.theme',
                });

                this.createNotificationSuccess({
                    title: this.$tc('global.default.success'),
                    message: this.$tc(
                        'zen-childtheme-generator.messages.success.created'
                    ).replace(/%childThemeName%/g, this.childThemeName),
                });
            } catch {
                this.createNotificationError({
                    title: this.$tc('global.default.error'),
                    message: this.$tc('global.default.error'),
                });
            }

            this.selectedTheme = null;
            this.childThemeName = '';
        },

        validateChildThemeAuthor() {
            this.isChildThemeAuthorValid =
                !(this.childThemeAuthor === '') &&
                !(this.childThemeAuthor.trim() === '');
        },

        validateChildThemeName() {
            this.isChildThemeNameValid = false;
            this.hideErrors();

            const regex = /^[a-zA-Z0-9 ]+$/;

            if (this.childThemeName === '') {
                return;
            }

            if (this.childThemeName.length < 3) {
                this.showErrorNameToShort = true;
                return;
            }

            if (!regex.test(this.childThemeName)) {
                this.showErrorNameWrongFormat = true;
                return;
            }

            if (this.childThemeName.charAt(0) === ' ') {
                this.showErrorNameNoOpeningSpace = true;
                return;
            }

            if (!/[A-Z]/.test(this.childThemeName.charAt(0))) {
                this.showErrorNameNoCapital = true;
                return;
            }

            this.isChildThemeNameValid = true;
        },

        hideErrors() {
            this.showErrorNameToShort = false;
            this.showErrorNameWrongFormat = false;
            this.showErrorNameNoCapital = false;
            this.showErrorNameNoOpeningSpace = false;
        },

        getBasicHeaders(additionalHeaders = {}) {
            const basicHeaders = {
                Accept: 'application/json',
                Authorization: `Bearer ${this.loginService.getToken()}`,
                'Content-Type': 'application/json',
            };

            return { ...basicHeaders, ...additionalHeaders };
        },
    },
});
