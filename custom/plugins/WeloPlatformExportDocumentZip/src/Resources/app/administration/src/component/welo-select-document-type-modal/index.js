import template from './welo-select-document-type-modal.html.twig';
import './index.scss';

const {Component} = Shopware;
const { Criteria } = Shopware.Data;

Component.register('welo-select-document-type-modal', {
    template,

    inject: [
        'repositoryFactory',
        'feature',
    ],

    emits: [
        'modal-close',
        'update:value',
        'download-documents',
    ],

    props: {
        ids: {
            type: Object,
            required: true,
        },
    },

    data() {
        return {
            isLoading: false,
            documentTypes: [],
            documentTypeCollection: null,
            documentType: null,
            selectedDocumentTypes: [], // this will hold the selected checkboxes
        };
    },

    computed: {
        documentRepository() {
            return this.repositoryFactory.create('document');
        },

        documentTypeRepository() {
            return this.repositoryFactory.create('document_type');
        },

        documentTypeCriteria() {
            return new Criteria(1, 100).addSorting(Criteria.sort('name', 'ASC'));
        },
    },

    created() {
        this.createdComponent();
    },

    methods: {
        async createdComponent() {
            this.isLoading = true;
            const selectedIds = this.ids; // Selected orderIds
            const documentTypes = await this.documentTypeRepository.search(this.documentTypeCriteria);
            const results = [];

            for (const docType of documentTypes) {
                const exists = await this.doesDocumentExistForOrders(docType.id, selectedIds);

                results.push({
                    value: docType.id,
                    name: docType.translated.name,
                    disabled: !exists // Disable if no existing document found
                });

                if (exists) {
                    this.selectedDocumentTypes.push(docType.id);
                }
            }

            this.documentTypes = results;
            this.isLoading = false;
        },

        async doesDocumentExistForOrders(documentTypeId, orderIds) {
            const criteria = new Criteria(1, 1); // Only need to know if at least one exists
            criteria.addFilter(Criteria.equals('documentTypeId', documentTypeId));
            criteria.addFilter(Criteria.equalsAny('orderId', orderIds));

            const result = await this.documentRepository.search(criteria);
            return result.length > 0 || result.total > 0;
        },

        onCheckboxChange(checked, value) {
            if (checked) {
                if (!this.selectedDocumentTypes.includes(value)) {
                    this.selectedDocumentTypes.push(value);
                }
            } else {
                this.selectedDocumentTypes = this.selectedDocumentTypes.filter(v => v !== value);
            }
        },

        onDownload() {
            this.$emit('download-documents', this.selectedDocumentTypes);
        }
    },
});
