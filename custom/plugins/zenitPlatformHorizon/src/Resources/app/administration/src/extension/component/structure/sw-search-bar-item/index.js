import template from './sw-search-bar-item.html.twig';

const { Component } = Shopware;
const registry = Component.getComponentRegistry();

// prevent registering this multiple times if multiple zenit themes are installed - crucial here
// since the template block below is appended via {% parent %}, so a duplicate override would
// stack another copy of the same result markup instead of just being harmlessly redundant
if (!registry.has('zen-search-bar-item-theme-config-override')) {
    Component.register('zen-search-bar-item-theme-config-override', {});

    Component.override('sw-search-bar-item', {
        template,

        computed: {
            zenThemeConfigRoute() {
                return {
                    name: 'sw.theme.manager.detail',
                    params: { id: this.item.themeId },
                    query: {
                        zenTab: this.item.tabName,
                        zenBlock: this.item.blockName,
                        zenSection: this.item.sectionName,
                        zenField: this.item.fieldName,
                    },
                };
            },

            // path down to (but excluding) the level the hit itself matched on
            zenThemeConfigBreadcrumb() {
                const { tabLabel, blockLabel, sectionLabel, sectionName, fieldName } = this.item;
                const parts = [tabLabel];

                if (fieldName) {
                    parts.push(blockLabel, sectionLabel);
                } else if (sectionName) {
                    parts.push(blockLabel);
                }

                return parts.filter(Boolean).join(' › ');
            },

            // combined with the label into a single text node so it always sits directly next to it,
            // regardless of how the surrounding flex layout spaces out the label/breadcrumb children
            zenThemeConfigDisplayLabel() {
                if (!this.item.matchedVariable) {
                    return this.item.label;
                }

                return `${this.item.label} | ${this.item.fieldName}`;
            },
        },
    });
}
