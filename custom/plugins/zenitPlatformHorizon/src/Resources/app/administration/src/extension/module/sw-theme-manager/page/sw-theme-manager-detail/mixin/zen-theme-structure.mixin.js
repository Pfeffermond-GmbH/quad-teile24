// reshapes Shopware's structured theme fields (tabs, sections) once they are loaded
export const zenThemeStructureMethods = {
    // @deprecated tag:v6.8.0 - @zenit - check if sortTabs is still necessary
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

    // Shopware orders sections by insertion order, so an inherited sw-* field can pull its
    // section to the front. We reorder each block's sections by the numeric `order` declared on
    // the section in config.sections, looked up by name (base_config is a MySQL JSON column whose
    // object key order is not preserved). Sections without an `order` keep their relative
    // position, thanks to the stable Array.sort.
    sortSections() {
        const tabs = this.structuredThemeFields?.tabs;
        const sections = this.theme?.baseConfig?.sections;

        if (!tabs || !sections) {
            return;
        }

        const order = name => sections[name]?.order ?? Number.MAX_SAFE_INTEGER;

        Object.values(tabs).forEach(tab => {
            Object.values(tab.blocks || {}).forEach(block => {
                if (!block.sections) {
                    return;
                }

                block.sections = Object.fromEntries(
                    Object.entries(block.sections).sort(([a], [b]) => order(a) - order(b)),
                );
            });
        });
    },

    replaceText() {
        for (const tab of Object.values(this.structuredThemeFields.tabs)) {
            for (const block of Object.values(tab.blocks)) {
                for (const section of Object.values(block.sections)) {
                    if (!section.label?.includes(' | ')) {
                        continue;
                    }

                    const parts = section.label.split(' | ');
                    section.label = parts[0];
                    section.sublabel = parts[1];
                }
            }
        }
    },
};
