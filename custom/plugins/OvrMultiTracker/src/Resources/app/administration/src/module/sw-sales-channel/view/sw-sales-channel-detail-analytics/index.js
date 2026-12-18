import template from './sw-sales-channel-detail-analytics.html.twig';

const {Component, Context} = Shopware;
const {Criteria} = Shopware.Data;

Component.override('sw-sales-channel-detail-analytics', {
    template,
    data() {
        return {
            privacyModeOptions: [
                {
                    label: "Standard",
                    value: 0
                },
                {
                    label: "Permanent",
                    value: 1
                },
                {
                    label: "ConsentManager",
                    value: 2
                },
                {
                    label: "Usercentrics",
                    value: 3
                }
            ],
            numericFields: [
                'facebookPixelId',
                'bingAdsUetId',
                'hotjarId'
            ]
        }
    },
    watch: {
        salesChannel: {
            deep: true,
            handler() {
                this.createExtendedAnalyticsData();
                this.filterNumericFields();
            }
        }
    },

    created() {
        this.createExtendedAnalyticsData();
    },

    methods: {
        createExtendedAnalyticsData() {
            if (this.salesChannel && !this.salesChannel.extensions.salesChannelExtendedAnalytics) {
                const repository = this.repositoryFactory.create('sales_channel_extended_analytics');
                let salesChannelExtendedAnalytics = repository.create(Context.api);
                salesChannelExtendedAnalytics.privacyMode = 0;
                salesChannelExtendedAnalytics.googleAnalyticsFour = true;
                this.$set(this.salesChannel.extensions, 'salesChannelExtendedAnalytics', salesChannelExtendedAnalytics);
            }
        },
        filterNumericFields() {
            if (this.salesChannel && this.salesChannel.extensions.salesChannelExtendedAnalytics) {
                this.numericFields.forEach(field => {
                    let value = this.salesChannel.extensions.salesChannelExtendedAnalytics[field];
                    this.salesChannel.extensions.salesChannelExtendedAnalytics[field] = value.replace(/\D/g, '');
                });
            }
        }
    }
});