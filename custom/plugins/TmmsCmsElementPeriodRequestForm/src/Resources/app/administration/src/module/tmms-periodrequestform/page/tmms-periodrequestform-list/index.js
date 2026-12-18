import template from './tmms-periodrequestform-list.html.twig';

const { Mixin } = Shopware;
const { Criteria } = Shopware.Data;

export default {
    template,

    inject: [
        'repositoryFactory',
        'acl'
    ],

    mixins: [
        Mixin.getByName('listing'),
    ],

    data() {
        return {
            periodrequestform: null,
            sortBy: 'createdAt',
            sortDirection: 'DESC',
            isLoading: false,
            repository: null
        };
    },

    metaInfo() {
        return {
            title: this.$createTitle(),
        };
    },

    computed: {
        periodrequestformRepository() {
            return this.repositoryFactory.create('periodrequestform');
        },

        periodrequestformColumns() {
            return this.getPeriodRequestFormColumns();
        },

        dateFilter() {
            return Shopware.Filter.getByName('date');
        },
    },

    methods: {
        getList() {
            this.isLoading = true;

            const criteria = new Criteria(this.page, this.limit);

            criteria.setTerm(this.term);
            criteria.addSorting(Criteria.sort(this.sortBy, this.sortDirection));

            if (this.periodrequestformRepository !== null) {
                return this.periodrequestformRepository.search(criteria, Shopware.Context.api)
                .then((searchResult) => {
                    this.periodrequestform = searchResult;
                    this.total = searchResult.total;
                    this.isLoading = false;

                    return this.periodrequestform;
                });
            }
        },

        updateTotal({ total }) {
            this.total = total;
        },

        getPeriodRequestFormColumns() {
            return [
                {
                    property: 'createdAt',
                    dataIndex: 'createdAt',
                    allowResize: true,
                    label: 'periodrequestform.list.columnCreatedAt',
                }, {
                    property: 'salutation',
                    dataIndex: 'salutation',
                    allowResize: true,
                    label: 'periodrequestform.list.columnSalutation',
                    routerLink: 'tmms.periodrequestform.detail',
                }, {
                    property: 'firstname',
                    dataIndex: 'firstname',
                    allowResize: true,
                    label: 'periodrequestform.list.columnFirstname',
                    routerLink: 'tmms.periodrequestform.detail',
                }, {
                    property: 'lastname',
                    dataIndex: 'lastname',
                    allowResize: true,
                    label: 'periodrequestform.list.columnLastname',
                    routerLink: 'tmms.periodrequestform.detail',
                }, {
                    property: 'email',
                    dataIndex: 'email',
                    allowResize: true,
                    label: 'periodrequestform.list.columnEmail',
                }, {
                    property: 'phone',
                    dataIndex: 'phone',
                    allowResize: true,
                    label: 'periodrequestform.list.columnPhone',
                }, {
                    property: 'date',
                    dataIndex: 'date',
                    allowResize: true,
                    label: 'periodrequestform.list.columnDate',
                    inlineEdit: 'string',
                }, {
                    property: 'originname',
                    dataIndex: 'originname',
                    allowResize: true,
                    label: 'periodrequestform.list.columnOriginname',
                }, {
                    property: 'comment',
                    dataIndex: 'comment',
                    allowResize: true,
                    label: 'periodrequestform.list.columnComment',
                }, {
                    property: 'confirmed',
                    dataIndex: 'confirmed',
                    allowResize: true,
                    label: 'periodrequestform.list.columnConfirmed',
                    inlineEdit: 'boolean',
                }, {
                    property: 'answered',
                    dataIndex: 'answered',
                    allowResize: true,
                    label: 'periodrequestform.list.columnAnswered',
                    inlineEdit: 'boolean',
                }
            ];
        },
    },
};
