export const zenThemeDetectionData = () => ({
    zenPrefix: 'zenitPlatform',
    zenThemeAncestorNames: [],
});

export const zenThemeDetectionComputed = {
    isZenTheme() {
        if (this.theme && this.theme.technicalName && this.theme.technicalName.includes(this.zenPrefix)) {
            return true;
        }

        return this.zenThemeAncestorNames.some(name => name.includes(this.zenPrefix));
    },

    isZenBaseTheme() {
        return this.isZenTheme && !this.theme?.parentThemeId;
    },

    // route key of the main zenit theme this theme (or one of its parents) belongs to, e.g. "sphere"
    zenThemeRouteKey() {
        const names = [this.theme?.technicalName, ...this.zenThemeAncestorNames];

        for (const name of names) {
            if (!name?.startsWith(this.zenPrefix)) {
                continue;
            }

            const key = name.slice(this.zenPrefix.length).toLowerCase();

            if (this.$router.hasRoute(`zen.theme.${key}.wizard.index`)) {
                return key;
            }
        }

        return null;
    },
};

export const zenThemeDetectionMethods = {
    async loadZenThemeAncestorNames(theme) {
        const names = [];
        let parentId = theme?.parentThemeId ?? null;

        while (parentId) {
            const parent = await this.themeRepository.get(parentId);

            if (!parent) {
                break;
            }

            if (parent.technicalName) {
                names.push(parent.technicalName);
            }

            parentId = parent.parentThemeId;
        }

        this.zenThemeAncestorNames = names;
    },

    setZenPageClasses: function() {
        if (this.$el && this.isZenTheme) {
            this.$el.classList.add('zenit');
        }

        if (this.$el?.classList) {
            this.$el.classList.toggle('zen-base-theme', this.isZenBaseTheme);
        }
    },
};
