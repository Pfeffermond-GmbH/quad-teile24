const {Component, Context} = Shopware;
const { Criteria } = Shopware.Data;

Component.override('sw-sales-channel-detail', {

    methods: {
        getLoadSalesChannelCriteria() {
            let criteria = this.$super('getLoadSalesChannelCriteria');
            criteria.addAssociation('salesChannelExtendedAnalytics');
            return criteria;
        },
    }
});
