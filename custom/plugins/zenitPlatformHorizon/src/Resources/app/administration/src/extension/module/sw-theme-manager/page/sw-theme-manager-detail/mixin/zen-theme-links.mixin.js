export const zenThemeLinksComputed = {
    demoDataPlugin() {
        return this.demoDataPluginInstalled();
    },
};

export const zenThemeLinksMethods = {
    openPresetImportHorizon() {
        this.$router.push({ name: 'zen.theme.horizon.demodata.index', query: { mode: 'config' } });
    },

    openConfigBackupHorizon() {
        this.$router.push({ name: 'zen.theme.horizon.backup.index', query: { themeId: this.themeId } });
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
};
