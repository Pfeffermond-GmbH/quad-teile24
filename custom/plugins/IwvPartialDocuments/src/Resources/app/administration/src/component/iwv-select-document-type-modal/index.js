import template from './iwv-select-document-type-modal.html.twig';
import './iwv-select-document-type-modal.scss';

/**
 * @package checkout
 */

const { Criteria } = Shopware.Data;

Shopware.Component.register('iwv-select-document-type-modal', {
    template,

    inject: [
        'documentService',
        'repositoryFactory',
        'feature',  
    ],

    model: {
        prop: 'value',
        event: 'change',
    },

    props: {
        order: {
            type: Object,
            required: true,
        },

        value: {
            required: false,
            type: Object,
            default: null,
        },
    },

    data() {
        return {
            documentTypes: [],
            documentTypeCollection: null,
            documentType: null,
            invoiceExists: false,
            isLoading: false,
        };
    },

    computed: {
        filteredDocumentTypes() {
            const allowedTypes = ['storno', 'credit_note', 'delivery_note', 'invoice'];

            // Filter out document types that aren't in our allowed list
            return this.documentTypes.filter(document => {
                const documentType = this.documentTypeCollection?.get(document.value);
                return documentType && allowedTypes.includes(documentType.technicalName);
            });
        },

        creditItems() {
            const items = [];

            this.order.lineItems.forEach((lineItem) => {
                if (lineItem.type === 'credit') {
                    items.push(lineItem);
                }
            });

            return items;
        },

        documentRepository() {
            return this.repositoryFactory.create('document');
        },

        documentTypeRepository() {
            return this.repositoryFactory.create('document_type');
        },

        documentTypeCriteria() {
            return (new Criteria(1, 100))
                .addSorting(Criteria.sort('name', 'ASC'));
        },

        documentCriteria() {
            const criteria = new Criteria(1, 100);
            criteria.addFilter(Criteria.equals('order.id', this.order.id));
            criteria.addFilter(Criteria.equals('documentType.technicalName', 'invoice'));

            return criteria;
        },
    },

    created() {
        this.createdComponent();
    },

    methods: {
        createdComponent() {
            this.isLoading = true;

            this.documentRepository.searchIds(this.documentCriteria).then((documentCollection) => {
                this.invoiceExists = documentCollection.total > 0;

                this.documentTypeRepository.search(this.documentTypeCriteria).then((response) => {
                    this.documentTypeCollection = response;
                    this.documentTypes = response.map((documentType) => {
                        const option = {
                            value: documentType.id,
                            name: documentType.translated.name,
                            technicalName: documentType.technicalName,
                            disabled: !this.documentTypeAvailable(documentType),
                        };

                        if (documentType.technicalName === 'storno' || documentType.technicalName === 'credit_note') {
                            return this.addHelpTextToOption(option, documentType);
                        }

                        return option;
                    });
                    this.$nextTick(() => {
                        if (this.filteredDocumentTypes.length) {
                            const availableDocumentType = this.filteredDocumentTypes.find(
                                documentType => !documentType.disabled
                            );

                            if (availableDocumentType) {
                                this.documentType = availableDocumentType.value;
                                this.onRadioFieldChange();
                            }
                        }

                        this.isLoading = false;
                    });
                });
            });
        },

        documentTypeAvailable(documentType) {
            return (
                (
                    documentType.technicalName !== 'storno' &&
                    documentType.technicalName !== 'credit_note'
                ) ||
                (
                    (
                        documentType.technicalName === 'storno' ||
                        (
                            documentType.technicalName === 'credit_note' &&
                            this.creditItems.length !== 0
                        )
                    ) && this.invoiceExists
                )
            );
        },

        addHelpTextToOption(option, documentType) {
            option.helpText = this.$tc(`sw-order.components.selectDocumentTypeModal.helpText.${documentType.technicalName}`);

            return option;
        },

        onRadioFieldChange() {
                this.$emit('update:value', this.documentTypeCollection.get(this.documentType));

                return;

        },
    },
});
