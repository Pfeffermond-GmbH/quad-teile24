import template
    from './page/sw-order-list.html.twig';

const {Component} = Shopware;

Component.override('sw-order-list', {
    template: template,
    inject: [
        'WeloOrderDocumentExporterApiService',
    ],
    mixins: [
        'notification',
    ],
    data() {
        return {
            modalOpened: false,
            selectedIds: [],
        };
    },

    methods: {
        displayDownloadButton() {
            return Object.keys(this.selection).length <= 0;
        },

        onDownloadDocuments(selectedDocumentTypes) {
            if (!selectedDocumentTypes || selectedDocumentTypes.length === 0) {
                this.showErrorMessage(this.$t('welo-order-document-export.global.notification.no_type'), 'Fehler');
                return;
            }

            this.isLoading = true;
            this.onCloseModal();
            const ids = Object.keys(this.selection);

            if (ids.length > 0) {
                this.WeloOrderDocumentExporterApiService.exportOrders({
                    ids: JSON.stringify(ids),
                    documentTypeIds: JSON.stringify(selectedDocumentTypes),
                }).then((blob) => {
                    if (blob) {
                        const a = document.createElement('a');
                        a.href = window.URL.createObjectURL(blob);
                        a.download = blob.filename;
                        a.click();
                        this.createNotificationSuccess({
                            title: this.$tc('global.default.success'),
                            message: this.$t('welo-order-document-export.global.notification.success'),
                            autoClose: true
                        });
                    } else {
                        this.showErrorMessage(this.$t('welo-order-document-export.global.notification.no_document'), 'Fehler');
                    }
                    this.isLoading = false;

                }).catch((exception) => {
                    this.isLoading = false;
                    this.showErrorMessage(exception);
                });
            } else {
                this.isLoading = false;
                this.showErrorMessage(this.$t('welo-order-document-export.global.notification.no_order'));
            }
        },

        onOpenModal() {
            const ids = Object.keys(this.selection);

            this.selectedIds = ids;

            if (ids.length > 0) {
                this.modalOpened = true;
            } else {
                this.showErrorMessage(this.$t('welo-order-document-export.global.notification.no_order'));
            }
        },

        onCloseModal() {
            this.modalOpened = false;
        },

        showErrorMessage(value, type = "Error") {
            this.createNotificationError({
                title: type,
                message: value,
                autoClose: false
            });
        }
    },
});
