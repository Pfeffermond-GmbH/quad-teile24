import template from './swag-security-update-banner.html.twig';
import './swag-security-update-banner.scss';

const SNIPPET_PREFIX = 'swag-security-update-banner';

// Banner variants of the Administration version this plugin line supports
const VARIANTS = {
    warning: 'attention',
    critical: 'critical',
};

/**
 * @package framework
 */
Shopware.Component.register('swag-security-update-banner', {
    template,

    inject: [
        'swagSecurityApi',
        'acl',
    ],

    data() {
        return {
            status: null,
        };
    },

    computed: {
        /**
         * Describes the banner for the update status, or returns null if no banner is shown.
         */
        banner() {
            const level = this.status?.level;

            if (!Object.prototype.hasOwnProperty.call(VARIANTS, level)) {
                return null;
            }

            const banner = {
                variant: VARIANTS[level],
                titleKey: `${SNIPPET_PREFIX}.${level}.title`,
                messageKey: `${SNIPPET_PREFIX}.${level}.message`,
                messageParams: {
                    latestPluginVersion: this.status.latestPluginVersion ?? '',
                },
                vulnerabilitySummary: null,
                showUpdateButton: this.acl.can('system.plugin_maintain') === true,
            };

            if (level !== 'critical') {
                return banner;
            }

            banner.messageParams.coreVersion = this.status.latestCoreSecurityRelease ?? '';
            banner.vulnerabilitySummary = this.getVulnerabilitySummary(this.status.vulnerabilities);

            return banner;
        },
    },

    created() {
        this.loadStatus();
    },

    methods: {
        async loadStatus() {
            try {
                this.status = await this.swagSecurityApi.getUpdateStatus();
            } catch {
                // The server logs failing release feeds, the dashboard simply shows no banner
                this.status = null;
            }
        },

        getVulnerabilitySummary(summary) {
            const vulnerabilities = Array.isArray(summary?.vulnerabilities) ? summary.vulnerabilities : [];

            if (vulnerabilities.length === 0) {
                return null;
            }

            const severityKey = summary.highestSeverity ? `${SNIPPET_PREFIX}.severity.${summary.highestSeverity}` : null;

            return {
                // Without a known severity the summary must not render an empty "(highest severity: )"
                key: severityKey
                    ? `${SNIPPET_PREFIX}.critical.vulnerabilities`
                    : `${SNIPPET_PREFIX}.critical.vulnerabilitiesWithoutSeverity`,
                count: summary.count ?? vulnerabilities.length,
                severityKey,
                vulnerabilities,
            };
        },

        onUpdatePlugin() {
            this.$router.push({ name: 'sw.extension.my-extensions.listing.app' });
        },
    },
});
