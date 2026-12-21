import template from './zen-dashboard-index.html.twig';
import './zen-dashboard-index.scss';
import composerJson from '../../../../../../../../../composer.json'

const { Component } = Shopware;
const { Criteria } = Shopware.Data;

Component.register('zen-theme-horizon-index', {
    template,

    inject: ['repositoryFactory', 'acl'],

    data() {
        return {
            plugin: {},
            pluginJson: composerJson,
            isLoading: true,
        };
    },

    metaInfo() {
        return {
            title: this.$createTitle(),
        };
    },

    computed: {
        assetFilter() {
            return Shopware.Filter.getByName('asset');
        },

        pluginRepository() {
            return this.repositoryFactory.create('plugin');
        },
    },

    created() {
        this.loadPlugin();
    },

    methods: {
        async loadPlugin() {
            const pluginClass = this.pluginJson.extra['shopware-plugin-class'];
            const criteria = new Criteria();
            criteria.addFilter(Criteria.equals('plugin.name', pluginClass.slice(pluginClass.lastIndexOf('\\') + 1)));

            try {
                this.plugin = (await this.pluginRepository.search(criteria, Shopware.Context.api)).first() ?? {};
            } catch (error) {
                this.plugin = {};
            } finally {
                this.isLoading = false;
            }
        },

        openLink(url) {
            if (url) {
                window.open(url, '_blank', 'noopener');
            }
        },

        openRoute(name, params = {}) {
            this.$router.push({ name, params });
        },

        openExtensions() {
            this.openRoute('sw.extension.my-extensions.listing.theme');
        },
    },
});
