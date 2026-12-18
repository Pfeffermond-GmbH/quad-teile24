import template from './iwv-order-iwv-create-document-modal.html.twig';
import './iwv-order-iwv-create-document-modal.scss'

const {
    Utils,
    Store,
    Mixin
} = Shopware;
const {Criteria} = Shopware.Data;
const {
    get,
    format
} = Utils;

Shopware.Component.register('iwv-order-iwv-create-document-modal', {
    template,

    inject: ['repositoryFactory', 'orderService', 'documentService', 'acl', 'feature'],
    mixins: [
        Mixin.getByName('notification'),
    ],
    props: {

        context: {
            type: Object,
            required: true,
        },
        currentDocumentType: {
            type: Object,
            required: true,
        },
        editable: {
            type: Boolean,
            required: false,
            // TODO: Boolean props should only be opt in and therefore default to false
            default: true,
        },
    },

    created() {
        this.onInit();
    },

    data() {
        return {
			identifierToRemove: [],
            isLoading: false,
            selectedItems: {},
            searchTerm: '',
            nestedLineItemsModal: null,
            showDeleteModal: false,
            itemToDelete: null,
            showCantDeleteModal: false,
            isLoadingDocument: false,
            //currentDocumentType: 'invoice',
            hasNewVersionId: false,
            newVersionContext: null,
            oldVersionContext: null,
            oldOrderData: null,
            newDocumentId: null,
            versionsToDelete: [],
            firstVersion: null,
            liveOrder: null,
            downloadFileOnConfirm: false,
            draftOrder: null,
            deepLinkCodeDraft: null,
            draftContext: null,
            documentConfig: {
                custom: {
                    deliveryDate: (new Date()).toISOString(),
                    deliveryNoteDate: (new Date()).toISOString(),
                    creditNoteNumber: '',
                    invoiceNumber: '',
                    documentComment: '',
                },
                //documentNumber: 0,
                documentDate: new Date().toISOString(),
            },
            invoiceNumbers: [],
        };
    },

    methods: {

        

        onConfirm() {

            const selectedInvoice = this.invoices.filter((item) => {
                return item.config.custom.invoiceNumber === this.documentConfig.custom.invoiceNumber;
            })[0];

            this.onCreateDocument({}, null, selectedInvoice?.id);
        },

        onPreview() {
            this.onPreviewDocument();
        },

        onCancel() {
            this.isLoadingDocument = true;

            this.cancelOrder().then(()=>{
                this.isLoadingDocument = false;
                this.draftOrder = null;
                this.deepLinkCodeDraft = null;
                this.draftContext = null;
                return this.$emit('modal-cancel');
            })

        },

        onInlineEditSave(item) {
            return new Promise((resolve) => {
                if (item.isNew()) {
                    if (item.type === "product") {
                        this.orderService.addProductToOrder(
                            this.draftOrder.id,
                            this.draftOrder.versionId,
                            item.identifier,
                            item.quantity,
                        ).then((lineItem) => {
                            this.recalculateAndReload().then(() => {
                            this.identifierToRemove.push(item.identifier);
                            resolve(lineItem);
                            });
                        });
                    } else if (item.type === "credit") {
                        this.orderService.addCreditItemToOrder(
                            this.draftOrder.id,
                            this.draftOrder.versionId,
                            item,
                        ).then((lineItem) => {
                            this.$emit('item-edit');
                            resolve(lineItem);
                        });
                    } else {
                        this.orderService.addCustomLineItemToOrder(
                            this.draftOrder.id,
                            this.draftOrder.versionId,
                            item,
                        ).then((lineItem) => {
                            this.$emit('item-edit');
                            resolve(lineItem);
                        });
                    }
                } else {
                    this.saveAndRecalculate();
                    resolve();
                }
            });
        },

        recalculateAndReload() {
            Store.get('swOrderDetail').setLoading('order', true);

            return this.orderService.recalculateOrder(this.draftOrder.id, this.draftContext.versionId, {}, {}).then(() => {
                return this.reloadEntityData();
            }).catch((error) => {
                this.onError('error', error);
            }).finally(() => {
                Store.get('swOrderDetail').setLoading('order', false);

                return Promise.resolve();
            });
        },

        saveAndRecalculate() {
            Store.get('swOrderDetail').setLoading('order', true);

            return this.orderRepository.save(this.draftOrder, this.draftContext).then(() => {
                return this.orderService.recalculateOrder(this.draftOrder.id, this.draftContext.versionId, {}, {});
            }).then(() => {
                return this.reloadEntityData();
            }).catch((error) => {
                this.onError('error', error);
            })
                .finally(() => {
                    Store.get('swOrderDetail').setLoading('order', false);

                    return Promise.resolve();
                });
        },

        onInlineEditCancel() {
            this.$emit('item-cancel');
        },

		onAddProduct() {
			this.addBlankProductLine();
		},

		addBlankProductLine() {
    		const item = this.createNewOrderLineItem();
    		item.type = 'product';
    		this.draftOrder.lineItems.unshift(item);
		},

        createNewOrderLineItem() {
            const item = this.orderLineItemRepository.create();
            item.versionId = this.draftOrder.versionId;
            item.priceDefinition = {
                isCalculated: false,
                taxRules: [{
                    taxRate: 0,
                    percentage: 100
                }],
                price: 0,
            };
            item.price = {
                taxRules: [{taxRate: 0}],
                unitPrice: 0,
                quantity: 1,
                totalPrice: 0,
            };
            item.quantity = 1;
            item.unitPrice = '...';
            item.totalPrice = '...';
            item.precision = 2;
            item.label = '';
            item.payload = {
                productNumber: '',
            };

            return item;
        },

        onInsertBlankItem() {
            const item = this.createNewOrderLineItem();
            item.description = 'custom line item';
            item.type = "custom";
            this.draftOrder.lineItems.unshift(item);
        },

        onInsertExistingItem() {
            const item = this.createNewOrderLineItem();
            item.type = "product";
            this.draftOrder.lineItems.unshift(item);
        },

        onInsertCreditItem() {
            const item = this.createNewOrderLineItem();
            item.description = 'credit line item';
            item.type = "credit";
            this.draftOrder.lineItems.unshift(item);
        },

        onSelectionChanged(selection) {
            this.selectedItems = selection;
        },

        onDeleteSelectedItems() {
            const deletionPromises = [];

            Object.values(this.selectedItems).forEach((item) => {
                if (item.isNew()) {
                    const itemIndex = this.draftOrder.lineItems.findIndex(lineItem => item.id === lineItem?.id);
                        this.draftOrder.lineItems.splice(itemIndex, 1);
                }

                deletionPromises.push(this.orderLineItemRepository.delete(item.id, this.draftContext));
            });

            if (!deletionPromises.length) {
                this.selectedItems = {};
                this.$refs.dataGrid.resetSelection();
                return;
            }

            Promise.all(deletionPromises).then(() => {
                this.$emit('item-delete');
                this.selectedItems = {};
                this.$refs.dataGrid.resetSelection();
            });
        },        onDeleteItem(item, itemIndex) {

            const hasSurcharge = this.orderLineItems.filter((itemNew) => (
                itemNew.type === 'surchargeDiscount' && itemNew.id !== item.id
            )).length > 0

            if (this.orderLineItems.length < 2)
            {
                this.showCantDeleteModal = true;
                return;
            }

            if (this.orderLineItems.length < 3 && hasSurcharge)
            {
                this.showCantDeleteModal = true;
                return;
            }

            if (item.isNew()) {
                this.draftOrder.lineItems.splice(itemIndex, 1);
                return;
            }            // Store the item to delete and show modal
            this.itemToDelete = item;
            this.showDeleteModal = true;
        },        onCloseDeleteModal() {
            this.showDeleteModal = false;
            this.itemToDelete = null;
        },

        onCloseCantDeleteModal() {
            this.showCantDeleteModal = false;
        },        onConfirmDelete() {
            if (!this.itemToDelete) {
                return;
            }

            this.orderLineItemRepository.delete(this.itemToDelete.id, this.draftContext).then(() => {
                this.recalculateAndReload();
            });

            this.onCloseDeleteModal();
        },

        itemCreatedFromProduct(id) {
            const item = this.orderLineItems.find((elem) => {
                return elem.id === id;
            });
            return item.isNew() && item.type === "product";
        },

        onSearchTermChange(searchTerm) {
            this.searchTerm = searchTerm.toLowerCase();
        },

        isCreditItem(id) {
            const item = this.orderLineItems.find((elem) => {
                return elem.id === id;
            });
            return item.type === "credit";
        },

        isProductItem(item) {
            return item.type === "product";
        },

        isPromotionItem(item) {
            return item.type === "promotion";
        },

        isSurchargeDiscount(item) {
            return item.type === "surchargeDiscount";
        },

        isStackable(item)
        {
            return item.stackable === 0;
        },

        getMinItemPrice(id) {
            if (this.isCreditItem(id)) {
                return null;
            }
            return 0;
        },

        showTaxValue(item) {
            return (this.isCreditItem(item.id) || this.isPromotionItem(item)) && (item.price.taxRules.length > 1)
                ? this.$tc('sw-order.detailBase.textCreditTax')
                : `${item.price.taxRules[0].taxRate} %`;
        },

        checkItemPrice(price, item) {
            if (this.isCreditItem(item.id)) {
                item.priceDefinition.price = Math.abs(price) * -1;
                return;
            }

            item.priceDefinition.price = price;
        },

        tooltipTaxDetail(item) {
            const sortTaxes = [...item.price.calculatedTaxes].sort((prev, current) => {
                return prev.taxRate - current.taxRate;
            });

            const decorateTaxes = sortTaxes.map((taxItem) => {
                return this.$tc('sw-order.detailBase.taxDetail', 0, {
                    taxRate: taxItem.taxRate,
                    tax: format.currency(taxItem.tax, this.draftOrder.currency.isoCode),
                });
            });

            return {
                showDelay: 300,
                message: `${this.$tc('sw-order.detailBase.tax')}<br>${decorateTaxes.join('<br>')}`,
            };
        },

        openNestedLineItemsModal(item) {
            this.nestedLineItemsModal = item;
        },

        closeNestedLineItemsModal() {
            this.nestedLineItemsModal = null;
        },

        hasChildren(item) {
            return item.children && item.children.length > 0;
        },

        hasMultipleTaxes(item) {
            return get(item, 'price.calculatedTaxes') && item.price.calculatedTaxes.length > 1;
        },

        updateItemQuantity(item) {
            if (item.type !== "custom") {
                return;
            }

            const oldOrderItem = this.oldOrderData.lineItems.find((elem) => {
                return elem.id === item.id
            })
            if (item.quantity > oldOrderItem.quantity) {
                item.priceDefinition.quantity = oldOrderItem.quantity
                return;
            }

            item.priceDefinition.quantity = item.quantity;
        },

        getMaxItemQuantity(item) {
            const oldOrderItem = this.oldOrderData.lineItems.find((elem) => {
                return elem.id === item.id
            })
			if (oldOrderItem) {
            	return oldOrderItem.quantity;
			}
			return 0;
        },

        showTaxRulesInlineEdit(item) {
            return !this.itemCreatedFromProduct(item.id) &&
                item.priceDefinition &&
                item.priceDefinition.taxRules &&
                !this.isCreditItem(item.id);
        },

        createDocument(orderId, documentTypeName, params, referencedDocumentId, file) {
            return this.documentService.createDocument(
                orderId,
                documentTypeName,
                params,
                referencedDocumentId,
                {},
                {},
                file,
            );
        },

        invoiceNumberChange(){
            return ;

        },

        createNewVersionId(isBase = false) {
            return this.orderRepository.createVersion(this.draftOrder.id, isBase ? Shopware.Context.api : this.draftContext).then((newContext) => {
                this.hasNewVersionId = true;
                this.draftContext = newContext;
                if (isBase) {
                    Store.get('swOrderDetail').versionContext = newContext;
                }

                this.orderRepository.get(this.draftOrder.id, newContext, this.orderCriteria).then((response) => {
                    if (isBase) {
                        Store.get('swOrderDetail').order = response;
                    }
                    Store.get('swOrderDetail').setLoading('order', false);
                    this.draftOrder = response;
                    this.isLoading = false;

                    return Promise.resolve();
                }).catch(() => {
                    Store.get('swOrderDetail').setLoading('order', false);

                    return Promise.reject();
                });
            });
        },

        reloadEntityData() {
            Store.get('swOrderDetail').setLoading('order', true);

            return this.orderRepository.get(this.draftOrder.id, this.draftContext, this.orderCriteria).then((response) => {
                if (this.$route.name !== 'sw.order.detail.documents') {
                    this.hasOrderDeepEdit = true;
                }

                this.draftOrder = response;
                Store.get('swOrderDetail').setLoading('order', false);
                this.isLoading = false;

                return Promise.resolve();
            }).catch(() => {
                Store.get('swOrderDetail').setLoading('order', false);

                return Promise.reject();
            });
        },

        async onInit(){
            this.documentConfig.documentDate = (new Date()).toISOString();

            const invoiceNumbers = this.order.documents
                .filter(document => {
                    return document.documentType.technicalName === 'invoice';
                })
                .map(item => {
                    return item.config.custom.invoiceNumber;
                });
            this.invoiceNumbers = [...new Set(invoiceNumbers)]
                .sort()
                .map(num => ({ value: num, label: num }));
            this.oldVersionContext = this.versionContext;
            this.oldOrderData = this.order;

            this.draftOrder = this.order;
            this.draftContext = this.versionContext;

            this.createNewVersionId()

        },

        onShippingChargeEdited(amount) {
            this.delivery.shippingCosts.unitPrice = amount;
            this.delivery.shippingCosts.totalPrice = amount;

            this.saveAndRecalculate();
        },

        async onPreviewDocument() {
            this.isLoadingDocument = true;
            let versionId = null;
            try {
                await this.orderRepository.get(this.draftOrder.id, this.draftContext, this.orderCriteria)
                .then(async (response) => {

                    await this.documentService.getDocumentPreview(
                        this.draftOrder.id,
                        response.deepLinkCode,
                        this.currentDocumentType.technicalName,
                        this.documentConfig,
                        this.draftContext.versionId
                    ).then((documentResponse) => {

                        if (documentResponse?.data) {
                            const link = document.createElement('a');
                            link.href = URL.createObjectURL(documentResponse.data);
                            link.target = '_blank';
                            link.dispatchEvent(new MouseEvent('click'));
                            link.remove();
                        } else {
                            throw new Error("No preview data received.");
                        }
                        return documentResponse
                    })
                    return response;
                })

            } catch (error) {
                console.error('Document preview failed:', error);
            } finally {

                if (versionId) {
                    try {
                        await this.orderRepository.deleteVersion(this.order.id, versionId, Shopware.Context.api);
                    } catch (cleanupError) {
                        console.warn('Failed to clean up temp version:', cleanupError);
                    }
                }

                this.isLoadingDocument = false;
            }
        },

        async onCreateDocument(params = {}, additionalAction, referencedDocumentId = null, file = null) {
            this.isLoadingDocument = true;

            await this.orderRepository.save(this.draftOrder, this.draftContext)
            .then(() => {
                return this.orderRepository.mergeVersion(this.draftContext.versionId, this.draftContext);
            }).catch((error) => {
                this.onError('error', error);
            });

            await this.$nextTick();

            try {
                const response = await this.createDocument(
                    this.draftOrder.id,
                    this.currentDocumentType.technicalName,
                    this.documentConfig,
                    referencedDocumentId,
                    file,
                );

                if (!response) {
                    return;
                }

                const documentId = Array.isArray(response)
                    ? response[0].documentId
                    : response?.data?.documentId;

                this.newDocumentId = documentId;

            } finally {
                await this.documentRepository.get(this.newDocumentId, Shopware.Context.api, new Criteria(1, 1)).then((documentData) => {
                    this.orderRepository.get(this.draftOrder.id, Shopware.Context.api, this.orderCriteria).then((response) => {
                        this.firstVersion = response.versionId;
                    })

                    Store.get('swOrderDetail').versionContext = this.oldVersionContext;
                    return this.reloadEntityData();

                });

                await this.restoreOldOrder();

                this.isLoadingDocument = false;
                this.$emit('modal-confirm');

            }

        },

        async restoreOldOrder() {

            this.createNewVersionId(true)
            .then(async () => {

                return await this.orderRepository.get(this.order.id, Shopware.Context.api, this.orderCriteria).then((response) => {
                    return this.liveOrder = response;
                    
                })
            })
            .then(async ()=> {

                this.draftOrder = this.order;
                this.draftContext = this.versionContext;
                return this.createNewVersionId()
            })
            .then(() => {
                this.identifierToRemove.forEach((id) => {
                    this.liveOrder.lineItems.splice(this.liveOrder.lineItems.findIndex(lineItem => lineItem.identifier === id), 1)
                })
                return true;
            })
            .then( () => {

                let changeableKeys = ['price', 'priceDefinition', 'quantity', 'totalPrice', 'unitPrice']
                let oldOrder = this.oldOrderData;
                this.liveOrder.lineItems.forEach((lineItem, index) => {

                    let item_id = lineItem.id;
                    //find item index with same id
                    let item_index = oldOrder.lineItems.findIndex((item) => {
                        return item.id === item_id;
                    })

                    if (lineItem.type === 'product')
                    {
                        Object.keys(lineItem).forEach(key => {
                            if (changeableKeys.indexOf(key) >= 0)
                            {
                                if (Array.isArray(lineItem[key]))
                                {
                                    lineItem[key].forEach((item, i) => {
                                        item = oldOrder.lineItems[item_index][key][i]
                                    })
                                }
                                else if (typeof(lineItem[key]) === 'object' && lineItem[key] !== null)
                                {
                                    Object.keys(lineItem[key]).forEach((subKey, i) => {
                                        lineItem[key][subKey] = oldOrder.lineItems[item_index][key][subKey]
                                    })
                                }
                                else
                                {
                                    lineItem[key] = oldOrder.lineItems[item_index][key]
                                }
                            }
                        })
                    }

                    if (lineItem.type === 'credit' )
                    {

                    }

                    this.liveOrder.lineItems[index] = lineItem;

                })

                return true;
            })
            .then(async () => {

                return await this.orderRepository.save(this.liveOrder, Shopware.Context.api)
                .then(() => {
                    return this.orderService.recalculateOrder(this.order.id, this.oldVersionContext.versionId, {}, {});
                })
                .then(() => {
                    return this.orderRepository.mergeVersion(this.oldVersionContext.versionId, this.oldVersionContext)
                });

            })
            .then(() => {
                return this.createNewVersionId(true);
            })

            return ;

        },

        async cancelOrder() {
            await this.orderRepository.get(this.order.id, Shopware.Context.api, this.orderCriteria)
            .then((response) => {
                return this.liveOrder = response;
            })
            .then(() => {
                return this.orderRepository.mergeVersion(this.oldVersionContext.versionId, this.oldVersionContext)
            }).then(() => {
                return this.createNewVersionId(true);
            })

            return;

        },        onError(msg) {
            this.$store.dispatch('notification/createNotification', {
                variant: 'error',
                title: this.$tc('global.default.error'),
                message: msg,
            });
        }
    },

    computed: {

        order() {
            return Store.get('swOrderDetail').order;
        },

        versionContext() {
            return Store.get('swOrderDetail').versionContext;
        },

        isEditing() {
            return Store.get('swOrderDetail').isEditing;
        },
        invoices() {
            return this.order.documents.filter((document) => {
                return document.documentType.technicalName === 'invoice';
            });
        },

        modalTitle() {
            if (this.currentDocumentType) {
                const documentTypeName = this.currentDocumentType?.translated?.name || this.currentDocumentType?.name;
                return `${this.$tc('sw-order.documentModal.modalTitle')} - ${documentTypeName}`;
            }

            return this.$tc('sw-order.documentModal.modalTitle');
        },

        isDeliveryNote() {
            return this.currentDocumentType.technicalName === 'delivery_note'
        },

        isCreditNoteDocument() {
            return this.currentDocumentType.technicalName === 'credit_note'
        },

        isCancellationDocument() {
            return this.currentDocumentType.technicalName === 'storno'
        },

        shippingCosts: {
            get() {
                return this.delivery?.shippingCosts?.totalPrice || 0.0;
            },
            set(value) {
                this.onShippingChargeEdited(value);
            },
        },

        showGridItems() {
            return this.currentDocumentType.technicalName === 'invoice' || this.currentDocumentType.technicalName === 'delivery_note' //|| (this.currentDocumentType.technicalName === 'credit_note' && this.documentConfig.custom.invoiceNumber > 0)
        },

        delivery() {
            return this.draftOrder.deliveries.length > 0 && this.draftOrder.deliveries[0];
        },

        documentTypeRepository() {
            return this.repositoryFactory.create('document_type');
        },

        documentRepository() {
            return this.repositoryFactory.create('document');
        },

        orderRepository() {
            return this.repositoryFactory.create('order');
        },



        orderLineItems() {
            if (this.currentDocumentType.technicalName === 'credit_note')
            {
                return this.draftOrder.lineItems
                    .filter((item) => {
                        return item.type === 'credit'
                    })
            }
            return this.draftOrder.lineItems;
        },

        orderCriteria() {
            const criteria = new Criteria(1, 25);

            criteria
                .addAssociation('currency')
                .addAssociation('orderCustomer.salutation')
                .addAssociation('language');

            criteria
                .getAssociation('lineItems')
                .addFilter(Criteria.equals('parentId', null))
                .addSorting(Criteria.sort('position', 'ASC'));

            criteria
                .getAssociation('lineItems.children')
                .addSorting(Criteria.naturalSorting('label'));

            criteria
                .addAssociation('salesChannel');

            criteria
                .addAssociation('addresses.country')
                .addAssociation('addresses.countryState')
                .addAssociation('deliveries.shippingMethod')
                .addAssociation('deliveries.shippingOrderAddress')
                .addAssociation('transactions.paymentMethod')
                .addAssociation('documents.documentType')
                .addAssociation('tags');

            criteria.addAssociation('stateMachineState');

            criteria
                .getAssociation('deliveries')
                .addAssociation('stateMachineState')
                .addSorting(Criteria.sort('shippingCosts.unitPrice', 'DESC'));

            criteria.getAssociation('transactions')
                .addAssociation('stateMachineState')
                .addSorting(Criteria.sort('createdAt'));

            criteria.addAssociation('billingAddress');

            return criteria;
        },

        orderCriteriaVersionId() {
            const criteria = new Criteria(1, 25);

            criteria
                .addSorting(Criteria.sort('autoIncrement', 'DESC'));

            return criteria;
        },

        canCreateDiscounts() {
            return this.acl.can('orders.create_discounts');
        },

        orderLineItemRepository() {
            return this.repositoryFactory.create('order_line_item');
        },

        lineItemTypes() {
            return LineItemType;
        },

        taxStatus() {
            return get(this.draftOrder, 'taxStatus', '');
        },

        displayRounded() {
            return this.draftOrder.totalRounding.interval !== 0.01
                || this.draftOrder.totalRounding.decimals !== this.draftOrder.itemRounding.decimals;
        },

        orderTotal() {
            if (this.displayRounded) {
                return this.draftOrder.price.rawTotal;
            }

            return this.draftOrder.price.totalPrice;
        },

        unitPriceLabel() {
            if (this.taxStatus === 'net') {
                return this.$tc('sw-order.detailBase.columnPriceNet');
            }

            if (this.taxStatus === 'tax-free') {
                return this.$tc('sw-order.detailBase.columnPriceTaxFree');
            }

            return this.$tc('sw-order.detailBase.columnPriceGross');
        },

        getLineItemColumns() {
            const columnDefinitions = [{
                property: 'quantity',
                dataIndex: 'quantity',
                label: 'sw-order.detailBase.columnQuantity',
                allowResize: false,
                align: 'right',
                inlineEdit: true,
                width: '90px',
            }, {
                property: 'label',
                dataIndex: 'label',
                label: 'sw-order.detailBase.columnProductName',
                allowResize: false,
                primary: true,
                inlineEdit: true,
                multiLine: true,
            }, {
                property: 'payload.productNumber',
                dataIndex: 'payload.productNumber',
                label: 'sw-order.detailBase.columnProductNumber',
                allowResize: false,
                align: 'left',
                visible: false,
            }, {
                property: 'unitPrice',
                dataIndex: 'unitPrice',
                label: this.unitPriceLabel,
                allowResize: false,
                align: 'right',
                inlineEdit: true,
                width: '120px',
            }];

            if (this.taxStatus !== 'tax-free') {
                columnDefinitions.push({
                    property: 'price.taxRules[0]',
                    label: 'sw-order.detailBase.columnTax',
                    allowResize: false,
                    align: 'right',
                    inlineEdit: true,
                    width: '90px',
                });
            }

            return [...columnDefinitions, {
                property: 'totalPrice',
                dataIndex: 'totalPrice',
                label: this.taxStatus === 'gross' ?
                    'sw-order.detailBase.columnTotalPriceGross' :
                    'sw-order.detailBase.columnTotalPriceNet',
                allowResize: false,
                align: 'right',
                width: '120px',
            }];
        },

        salesChannelId() {
            return this.draftOrder?.salesChannelId ?? '';
        },

        isProductNumberColumnVisible() {
            return this.$refs.dataGrid?.currentColumns
                .find(item => item.property === 'payload.productNumber')?.visible;
        },

        currency() {
            return this.draftOrder.currency;
        },

        currencyFilter() {
            return Shopware.Filter.getByName('currency');
        },
          deleteItemLabel() {
            if (!this.itemToDelete) return '';

            return this.itemToDelete.label ||
                   this.itemToDelete.payload?.productNumber ||
                   this.itemToDelete.identifier ||
                   'Unknown Item';        },

    }
});