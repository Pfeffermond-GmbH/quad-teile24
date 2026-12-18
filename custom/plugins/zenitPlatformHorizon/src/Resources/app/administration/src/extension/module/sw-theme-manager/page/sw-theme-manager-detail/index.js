import template from './sw-theme-manager-detail.html.twig';
import './sw-theme-manager-detail.scss';
import composerJson from '../../../../../../../../../../composer.json'

const httpClient = Shopware.Application.getContainer('init').httpClient;

const {Component} = Shopware;

Component.override('sw-theme-manager-detail', {
    template,

    inject: [
        'loginService'
    ],

    data() {
        return {
            zenPrefix: 'zenitPlatform',
            themeName: '',
            themeNameUpper: '',
            presets: [],
            presetValues: [],
            presetImage: null,
            presetIndex: 0,
            selectedPreset: null,

            showImportModalHorizon: false,
            importModalIsLoading: false,
            presetJsonObjects: [],
            demoCount: 0,

            plugin: null,
            pluginJsonHorizon: composerJson,
            structuredThemeFields: {},
            activeToc: '',
            tabObserver: null,
        }
    },

    computed: {
        // we have to check multiple things, because some variables could be null if the theme was duplicated
        isZenTheme() {
            if (this.parentTheme && this.parentTheme.technicalName.includes(this.zenPrefix) && this.parentTheme.themeJson.configImport && this.parentTheme.themeJson.configImport.active === true) {
                this.demoCount = this.parentTheme.themeJson.configImport.demoCount;
                return true;
            } else if (this.theme && this.theme.technicalName && this.theme.technicalName.includes(this.zenPrefix) && this.theme.themeJson.configImport && this.theme.themeJson.configImport.active === true) {
                this.demoCount = this.theme.themeJson.configImport.demoCount;
                return true;
            }
            return false;
        },

        isThemeHorizon() {
            const pluginClass = this.pluginJsonHorizon['extra']['shopware-plugin-class'];
            const pluginName = pluginClass.slice(pluginClass.lastIndexOf("\\") + 1);

            // Child themes have no parent theme, duplicates may have
            if (this.parentTheme && !!this.parentTheme.technicalName) {
                return this.parentTheme.technicalName === pluginName;
            }

            if (this.theme && !!this.theme.technicalName) {
                return this.theme.technicalName.includes(pluginName);
            }

            return false;
        },

        detailClasses: function () {
            const classes = [];

            classes.push('zenit');
            classes.push('horizon');

            return classes;
        },

        hasContent() {
            return Object.values(this.structuredThemeFields).length > 0 && !this.isLoading;
        },

        demoDataPlugin() {
            return this.demoDataPluginInstalled();
        },

        assetFilter() {
            return Shopware.Filter.getByName('asset');
        }
    },

    watch: {
        isThemeHorizon() {
            this.setPageClassesHorizon();
        },

        hasContent(newVal) {
            if (newVal) {
                this.sortTabs();

                if (this.isThemeHorizon) {
                    this.replaceText();
                }
            }
        },

        shouldShowContent(newValue) {
            if (newValue) {
                this.waitForDOMToUpdate();
            }
        }
    },

    mounted() {
        this.setPageClassesHorizon();
    },

    methods: {
        setThemeName() {
            let selectedTheme;

            if (this.parentTheme && this.parentTheme.technicalName) {
                selectedTheme = this.parentTheme.technicalName;
            } else if (this.theme && this.theme.technicalName) {
                selectedTheme = this.theme.technicalName;
            } else {
                return;
            }

            selectedTheme = selectedTheme.startsWith(this.zenPrefix)
                ? selectedTheme.slice(this.zenPrefix.length)
                : selectedTheme;

            this.themeNameUpper = selectedTheme;
            this.themeName = selectedTheme.charAt(0).toLowerCase() + selectedTheme.slice(1);
        },

        selectPreset() {
            this.selectedPreset = this.presets[Number(this.presetIndex)];
            this.presetImage = this.presets[Number(this.presetIndex)];
        },

        getPreset(index) {
            return fetch(this.assetFilter('/zenitplatform' + this.themeName + '/administration/static/themeconfiguration/' + this.themeName + index + '.json'))
                .then(response => {
                    if (!response.ok || response.status === 404) {
                        return;
                    }

                    return response.json();
                })
                .then(jsonData => {
                    if (jsonData) {
                        this.presetJsonObjects.push(jsonData.config.fields);
                    }
                })
                .catch(() => {
                    //
                });
        },

        async openImportConfigurationModal() {
            this.setThemeName();

            // empty arrays because they would add up when model opened/closed multiple times
            this.presets = [];
            this.presetValues = [];

            if (this.themeName && this.demoCount !== 0) {
                this.importModalIsLoading = true;

                for(let index = 1; index <= this.demoCount; index++) {
                    await this.getPreset(index);
                }
                this.importModalIsLoading = false;

                for (let index = 1; index <= this.demoCount; index++) {
                    this.presets.push(this.themeName + index);
                    this.presetValues.push({
                        value: index - 1,
                        label: this.themeNameUpper + ' - Set ' + index
                    });
                }

                if (this.selectedPreset === null) {
                    this.selectedPreset = this.presets[0];
                }

                if (this.presetImage === null) {
                    this.presetImage = this.presets[0];
                }
            }

            this.showImportModalHorizon = true
        },

        closeImportModal() {
            this.showImportModalHorizon = false
        },

        async importConfiguration() {
            this.importModalIsLoading = true;

            const preset = this.presetJsonObjects[this.presetIndex];
            if (preset !== null) {
                try {
                    await this.processJsonObject();
                    this.applyPresetToThemeConfig(this.presetJsonObjects[this.presetIndex]);
                    this.closeImportModal();
                } catch {
                    //
                }
            }

            this.importModalIsLoading = false;
        },

        async importAndSaveConfiguration() {
            this.importModalIsLoading = true;

            const preset = this.presetJsonObjects[this.presetIndex];
            if (preset !== null) {
                try {
                    await this.processJsonObject();
                    this.applyPresetToThemeConfig(this.presetJsonObjects[this.presetIndex]);
                    this.closeImportModal();
                    this.importModalIsLoading = false;
                    return this.onSave();
                } catch {
                    this.importModalIsLoading = false;
                }
            }
        },

        // the jsonObject needs adjustments, because 'media'-fields need a UUID value and no URL
        async processJsonObject() {
            return new Promise((resolve, reject) => {
                httpClient({
                    method: 'post',
                    headers: this.getBasicHeaders(),
                    url: '/zen/theme/' + this.themeName + '/config-preset-processor',
                    responseType: 'json',
                    data: this.presetJsonObjects[this.presetIndex]
                }).then((response) => {
                    this.presetJsonObjects[this.presetIndex] = response['data'][0];
                    resolve();
                }).catch((error) => {
                    this.createNotificationError({
                        title: this.$t('global.default.error'),
                        message: this.$t('global.default.error'),
                    });
                    reject(error);
                });
            });
        },

        applyPresetToThemeConfig(preset) {
            // merge new values into current config
            this.currentThemeConfig = Shopware.Utils.object.deepMergeObject(this.themeConfig, preset);

            Object.keys(this.currentThemeConfig).forEach((key) => {
                const themeField = this.themeConfig[key];

                // remove unused or invalid fields
                if (!themeField || typeof themeField.type === 'undefined' || themeField.type === null) {
                    delete this.currentThemeConfig[key];
                    if (this.theme.configValues?.[key]) {
                        delete this.theme.configValues[key];
                    }
                    return;
                }

                // apply the value to the current theme config and remove inheritance
                const presetValue = preset[key]?.value ?? null;

                this.currentThemeConfig[key].value = presetValue;
                this.currentThemeConfig[key].isInherited = false;

                if (!this.theme.configValues) {
                    this.theme.configValues = {};
                }

                this.theme.configValues[key] = {
                    value: presetValue,
                    isInherited: false
                };
            });

            this.currentThemeConfigInitial = Shopware.Utils.object.cloneDeep(this.currentThemeConfig);
        },

        sortTabs() {
            if (!this.structuredThemeFields || !this.structuredThemeFields.tabs) {
                return;
            }

            const tabOrder = [
                'default',
                'typoColor',
                'logo',
                'header',
                'footer',
                'component',
                'listing',
                'detail',
                'account',
                'checkout',
            ];

            const originalTabs = this.structuredThemeFields.tabs;
            const sortedTabs = {};

            // sort tabs
            tabOrder.forEach(tabKey => {
                if (originalTabs.hasOwnProperty(tabKey)) {
                    sortedTabs[tabKey] = originalTabs[tabKey];
                }
            });

            // add additional tabs just in case
            Object.keys(originalTabs).forEach(tabKey => {
                if (!sortedTabs.hasOwnProperty(tabKey)) {
                    sortedTabs[tabKey] = originalTabs[tabKey];
                }
            });

            this.structuredThemeFields.tabs = sortedTabs;
        },

        demoDataPluginInstalled() {
            const apps = Shopware.Context.app.config.bundles;

            for (const app in apps) {
                if (app === 'zenitPlatformDemoData') {
                    return true;
                }
            }

            return false;
        },

        getBasicHeaders(additionalHeaders = {}) {
            const basicHeaders = {
                Accept: 'application/json',
                Authorization: `Bearer ${this.loginService.getToken()}`,
                'Content-Type': 'application/json',
            };

            return { ...basicHeaders, ...additionalHeaders };
        },

        setPageClassesHorizon: function() {
            if (this.$el) {
                this.detailClasses.forEach((cssClass) => {
                    if (this.isThemeHorizon) {
                        this.$el.classList.add(cssClass);
                        return;
                    }
                    this.$el.classList.remove(cssClass)
                });
            }
        },

        replaceText() {
            for (const tab of Object.values(this.structuredThemeFields.tabs)) {
                for (const block of Object.values(tab.blocks)) {
                    for (const section of Object.values(block.sections)) {
                        const parts = section.label.split(' | ');
                        section.label = parts[0];
                        section.sublabel = parts[1];
                    }
                }
            }
        },

        waitForDOMToUpdate() {
            // use setTimeout with a small timeout, so the DOM has some time
            setTimeout(() => {
                this.$nextTick(() => {
                    this.observeTabs();
                });
            }, 50);
        },

        onChangeTab() {
            this.$super('onChangeTab');

            this.waitForDOMToUpdate();
        },

        observeTabs() {
            if (this.tabObserver) {
                this.tabObserver.disconnect();
            }

            this.tabObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    const blockName = entry.target.id;
                    if (entry.isIntersecting) {
                        this.activeToc = blockName;
                    }
                });
            }, { threshold: 0.5 });

            const elements = document.querySelectorAll('.zen-theme-config-toc__anchor');
            elements.forEach(element => this.tabObserver.observe(element));
        },

        onScrollTo(value = null) {
            if (!value || value.length === 0) {
                return;
            }

            const element = document.getElementById(value);
            const container = document.querySelector('.sw-page .sw-page__main-content-inner');  // container element
            if (element && container) {
                const elementTop = element.getBoundingClientRect().top + container.scrollTop;
                const scrollToPosition = elementTop - 250;

                // scroll to target - take offset into account
                container.scrollTo({
                    top: scrollToPosition,
                    behavior: 'smooth',
                });
            }
        }
    },
});
