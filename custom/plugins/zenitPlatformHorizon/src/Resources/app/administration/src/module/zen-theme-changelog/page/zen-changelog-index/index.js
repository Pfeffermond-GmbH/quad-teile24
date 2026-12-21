import template from './zen-changelog-index.html.twig';
import './zen-changelog-index.scss';

const { Component } = Shopware;
const { Criteria } = Shopware.Data;
const httpClient = Shopware.Application.getContainer('init').httpClient;

const PLUGIN_NAME = 'zenitPlatformHorizon';
const API = '/zen/theme/horizon/changelog';
const TYPE_ORDER = ['breaking', 'feature', 'optimization', 'compatibility', 'accessibility', 'bugfix', 'info'];

Component.register('zen-theme-horizon-changelog-index', {
    template,

    inject: ['repositoryFactory', 'loginService'],

    data() {
        return {
            plugin: {},
            versions: [],
            isLoading: true,
            loadFailed: false,
        };
    },

    metaInfo() {
        return {
            title: this.$createTitle(),
        };
    },

    computed: {
        pluginRepository() {
            return this.repositoryFactory.create('plugin');
        },
    },

    created() {
        this.loadPlugin();
        this.loadChangelog();
    },

    methods: {
        groupEntries(entries) {
            return TYPE_ORDER
                .map((type) => ({ type, items: entries.filter((item) => (item.type || 'info') === type) }))
                .filter((group) => group.items.length > 0);
        },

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

        async loadChangelog() {
            try {
                const response = await httpClient.get(API, {
                    headers: {
                        Accept: 'application/json',
                        Authorization: `Bearer ${this.loginService.getToken()}`,
                    },
                    params: { locale: this.$i18n.locale },
                });

                this.versions = response.data.versions ?? [];
            } catch (error) {
                this.versions = [];
            } finally {
                this.loadFailed = this.versions.length === 0;
                this.isLoading = false;
            }
        },
    },
});
