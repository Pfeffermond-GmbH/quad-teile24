import template from './zen-page-toc.html.twig';
import './zen-page-toc.scss';

const { Component } = Shopware;

// the groups of the theme menu entry, like the areas of the dashboard
const ENTRIES = [
    { route: 'zen.theme.horizon.index', label: 'zen-theme-horizon.general.menuItemDashboard', privilege: 'theme.editor' },
    {
        heading: 'zen-theme-horizon.dashboard.sections.studio.title',
        entries: [
            { route: 'zen.theme.horizon.wizard.index', label: 'zen-theme-horizon-wizard.general.menuItem', privilege: 'theme.editor' },
            { route: 'zen.theme.horizon.demodata.config', label: 'zen-theme-horizon-demodata.start.config.title' },
            {
                route: 'zen.theme.horizon.demodata.demodata',
                label: 'zen-theme-horizon-demodata.start.demodata.title',
                activeRoutes: ['zen.theme.horizon.demodata.index'],
            },
        ],
    },
    {
        heading: 'zen-theme-horizon.dashboard.sections.customizer.title',
        entries: [
            { route: 'sw.theme.manager.index', label: 'zen-theme-horizon.dashboard.customizer.title', privilege: 'theme.editor' },
            { route: 'zen.theme.horizon.childtheme.index', label: 'zen-theme-horizon-childtheme.general.menuItem', privilege: 'theme.creator' },
        ],
    },
    {
        heading: 'zen-theme-horizon.dashboard.sections.cms.title',
        entries: [
            { route: 'sw.cms.index', label: 'sw-cms.general.mainMenuItemGeneral', privilege: 'cms.viewer' },
        ],
    },
    {
        heading: 'zen-theme-horizon.dashboard.sections.tools.title',
        entries: [
            { route: 'zen.theme.horizon.backup.index', label: 'zen-theme-horizon-backup.general.menuItem', privilege: 'theme.editor' },
            { external: true, label: 'zen-theme-horizon.dashboard.docs.title' },
            { route: 'zen.theme.horizon.changelog.index', label: 'zen-theme-horizon-changelog.general.menuItem', privilege: 'theme.editor' },
        ],
    },
];

/**
 * The navigation of the theme pages beside the page content: the areas of the dashboard with their
 * pages, the current page marked. It is the first element of the card view's content.
 */
Component.register('zen-page-toc', {
    template,

    inject: ['acl'],

    computed: {
        isVisible() {
            return (entry) => (!entry.route || this.$router.hasRoute(entry.route))
                && (!entry.privilege || this.acl.can(entry.privilege));
        },

        items() {
            const toItem = (entry) => ({
                key: entry.route ?? 'docs',
                route: entry.route,
                external: !!entry.external,
                label: this.$tc(entry.label),
                active: [entry.route, ...(entry.activeRoutes ?? [])].includes(this.$route.name),
            });

            return ENTRIES.flatMap((entry) => {
                if (!entry.heading) {
                    return this.isVisible(entry) ? [toItem(entry)] : [];
                }

                const children = entry.entries.filter(this.isVisible).map(toItem);

                return children.length
                    ? [{ key: entry.heading, heading: this.$tc(entry.heading) }, ...children]
                    : [];
            });
        },

        docsUrl() {
            return this.$t('zen-theme-horizon.support.docsUrl');
        },
    },
});
