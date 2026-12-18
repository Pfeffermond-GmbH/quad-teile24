import template from './sw-order-detail.html.twig'
import deDE from '../../snippet/de-DE';
import enGB from '../../snippet/en-GB';

Shopware.Component.override('sw-order-detail', {
    template,

    snippets: {
        'de-DE': deDE,
        'en-GB': enGB
    },

    methods: {
        onIwvCreateDocument(){
            //this.isIwvCreateDocumentModalOpen = true;
            this.showSelectDocumentTypeModal = true;
        },

        onIwvCreateDocumentModalCancel(){
            this.isIwvCreateDocumentModalOpen = false;
        },

        onIwvCreateDocumentModalConfirm(){
            this.isIwvCreateDocumentModalOpen = false;
        },

        onIwvCloseSelectDocumentTypeModal(persist = false){
            this.showSelectDocumentTypeModal = false;

            if (persist)
            {
                this.isIwvCreateDocumentModalOpen = true;
            }
        }
    },

    data() {
        return {
            isIwvCreateDocumentModalOpen: false,
            showSelectDocumentTypeModal: false,
            currentDocumentType: null,
        }
    },


});