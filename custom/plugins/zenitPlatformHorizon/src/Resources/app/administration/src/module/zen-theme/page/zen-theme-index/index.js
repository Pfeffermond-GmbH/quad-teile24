import template from './zen-theme-index.html.twig';
import './zen-theme-index.scss';
import themeJson from '../../../../../../../theme.json'
import composerJson from '../../../../../../../../../composer.json'

const { Component, Mixin } = Shopware;
const { Criteria } = Shopware.Data;

Component.register('zen-theme-horizon-index', {
    template,

    inject: [
        'repositoryFactory'
    ],

    mixins: [
        Mixin.getByName('notification'),
    ],

    data() {
        return {
            activeTabItem: null,
            plugin: {},
            themes: null,
            duplicateThemes: null,
            pluginJson: composerJson,
            themeJson: themeJson,
            isLoading: true
        };
    },

    metaInfo() {
        return {
            title: this.$createTitle()
        };
    },

    computed: {
        tabItems() {
            return [
                { label: this.$t('zen-theme-horizon.sidebar.styling'), name: 'styling' },
                { label: this.$t('zen-theme-horizon.sidebar.settings'), name: 'settings' },
                { label: this.$t('zen-theme-horizon.sidebar.documentation'), name: 'documentation' },
            ];
        },

        defaultTabItem() {
            return this.tabItems[0].name;
        },

        pluginRepository() {
            return this.repositoryFactory.create('plugin');
        },

        themeRepository() {
            return this.repositoryFactory.create('theme');
        },

        hasSalesChannel() {
            return this.getSalesChannel();
        },

        demoDataPlugin(){
            return this.demoDataPluginInstalled();
        },
    },

    filters: {
        reverse: function (value) {
            return value.slice().reverse()
        }
    },

    created() {
        this.getPlugin();
        this.getTheme();
    },

    mounted() {
        // Set first item as active
        this.activeTabItem = this.tabItems[0].name;
    },

    methods: {
        setActiveTabItem(item) {
            this.$emit('new-item-active', item);
            this.activeTabItem = item;
        },

        getPlugin() {
            const pluginClass = this.pluginJson['extra']['shopware-plugin-class'];
            const pluginName = pluginClass.slice(pluginClass.lastIndexOf("\\") + 1);

            this.isLoading = true;

            const pluginCriteria = new Criteria();
            pluginCriteria.addFilter(Criteria.equals('plugin.name', pluginName));

            this.pluginRepository.search(pluginCriteria, Shopware.Context.api).then((searchResult) => {
                this.plugin = searchResult.first();

                this.isLoading = false;
            })
        },

        getTheme() {
            this.isLoading = true;

            let themeName = this.pluginJson.name.slice(6);
            themeName = themeName.charAt(0).toUpperCase() + themeName.slice(1);

            const criteria = new Criteria();
            criteria.addAssociation('previewMedia');
            criteria.addAssociation('salesChannels');
            criteria.addFilter(
                Criteria.multi('OR', [
                    Criteria.contains("themeJson", "@zenitPlatform" + themeName),
                    Criteria.equals("technicalName", null) // get duplicates - filter them later
                ])
            );

            this.themeRepository.search(criteria, Shopware.Context.api).then((searchResult) => {
                this.themes = searchResult;
                this.filterThemeDuplicates();

                this.isLoading = false;
            });
        },

        filterThemeDuplicates() {
            const themeIds = this.themes.map(theme => theme.id);
            let filteredThemes = [];

            for (const theme in this.themes) {
                if (theme.technicalName) {
                    filteredThemes.push(theme);
                    continue;
                }

                if (contains(themeIds, theme.parentThemeId)) {
                    filteredThemes.push(theme);
                }
            }

            this.themes = filteredThemes;
        },

        getSalesChannel() {
            if (this.themes) {
                const arrayLength = this.themes.length;
                for (let i = 0; i < arrayLength; i++) {
                    if (this.themes[i].salesChannels.length) {
                        return true;
                    }
                }
            }
        },

        openThemeConfig(id) {
            if (!this.themes) {
                this.$router.push({ name: 'sw.theme.manager.index' });
            } else {
                this.$router.push({ name: 'sw.theme.manager.detail', params: { id: id } });
            }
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
    }
});
