(()=>{var d=Shopware.Classes.ApiService,r=class extends d{constructor(t,o,e="welo-order-document-export"){super(t,o,e),this.basicConfig={timeout:3e4}}exportOrders(t){let o=this.getBasicHeaders();return this.httpClient.post(`${this.getApiBasePath()}/export`,t,{responseType:"blob",baseURL:Shopware.Context.api.apiPath,headers:o}).then(e=>(typeof e.data=="object"&&e.headers&&e.headers["content-disposition"]&&e.headers["content-disposition"].split("filename=").length&&(e.data.filename=e.headers["content-disposition"].split("filename=")[1].split(";")[0]),d.handleResponse(e)))}},a=r;var{Application:l}=Shopware;l.addServiceProvider("WeloOrderDocumentExporterApiService",s=>{let t=l.getContainer("init");return new a(t.httpClient,s.loginService)});var c=`{% block sw_order_select_document_type_modal %}
<sw-modal
    :isLoading="isLoading"
    v-bind="$attrs"
    :title="$tc('welo-order-document-export.global.modal.title')"
    variant="small"
    class="welo-order-select-document-type-modal"
    @modal-close="$emit('modal-close', false)"
>
    {% block sw_order_select_document_type_modal_document_types %}
        <sw-checkbox-field
            :isLoading="isLoading"
            v-for="docType in documentTypes"
            class="sw-order-select-document-type-modal__radio-field"
            :key="docType.value"
            :label="docType.name"
            :value="docType.value"
            :disabled="docType.disabled"
            @update:value="onCheckboxChange($event, docType.value)"
        >
        </sw-checkbox-field>
    {% endblock %}

    <template #modal-footer>
        {% block sw_order_select_document_type_modal_footer_action_cancel %}
        <mt-button variant="secondary" @click="$emit('modal-close', false)">
            {{ $tc('global.default.cancel') }}
        </mt-button>
        {% endblock %}

        {% block sw_order_select_document_type_modal_footer_action_create %}
            <mt-button
                class="sw-document-list__button-welo_export_orders"
                variant="primary"
                @click="onDownload"
            >
                {{ $tc('welo-order-document-export.global.download') }}
            </mt-button>
        {% endblock %}
    </template>
</sw-modal>
{% endblock %}
`;var{Component:u}=Shopware,{Criteria:i}=Shopware.Data;u.register("welo-select-document-type-modal",{template:c,inject:["repositoryFactory","feature"],emits:["modal-close","update:value","download-documents"],props:{ids:{type:Object,required:!0}},data(){return{isLoading:!1,documentTypes:[],documentTypeCollection:null,documentType:null,selectedDocumentTypes:[]}},computed:{documentRepository(){return this.repositoryFactory.create("document")},documentTypeRepository(){return this.repositoryFactory.create("document_type")},documentTypeCriteria(){return new i(1,100).addSorting(i.sort("name","ASC"))}},created(){this.createdComponent()},methods:{async createdComponent(){this.isLoading=!0;let s=this.ids,t=await this.documentTypeRepository.search(this.documentTypeCriteria),o=[];for(let e of t){let n=await this.doesDocumentExistForOrders(e.id,s);o.push({value:e.id,name:e.translated.name,disabled:!n}),n&&this.selectedDocumentTypes.push(e.id)}this.documentTypes=o,this.isLoading=!1},async doesDocumentExistForOrders(s,t){let o=new i(1,1);o.addFilter(i.equals("documentTypeId",s)),o.addFilter(i.equalsAny("orderId",t));let e=await this.documentRepository.search(o);return e.length>0||e.total>0},onCheckboxChange(s,t){s?this.selectedDocumentTypes.includes(t)||this.selectedDocumentTypes.push(t):this.selectedDocumentTypes=this.selectedDocumentTypes.filter(o=>o!==t)},onDownload(){this.$emit("download-documents",this.selectedDocumentTypes)}}});var m=`{% block sw_order_list_smart_bar_actions_add %}
    {% parent %}
    {% block welo_export_documents_button %}
        <mt-button
            class="sw-document-list__button-welo_export_orders"
            variant="primary"
            size="default"
            :disabled="displayDownloadButton()"
            @click="onOpenModal"
        >
            {{ $tc('welo-order-document-export.global.exportOrders') }}
        </mt-button>
    {% endblock %}

    <welo-select-document-type-modal
        v-if="modalOpened"
        :ids="selectedIds"
        @modal-close="onCloseModal"
        @download-documents="onDownloadDocuments"
    />
{% endblock %}
`;var{Component:y}=Shopware;y.override("sw-order-list",{template:m,inject:["WeloOrderDocumentExporterApiService"],mixins:["notification"],data(){return{modalOpened:!1,selectedIds:[]}},methods:{displayDownloadButton(){return Object.keys(this.selection).length<=0},onDownloadDocuments(s){if(!s||s.length===0){this.showErrorMessage(this.$t("welo-order-document-export.global.notification.no_type"),"Fehler");return}this.isLoading=!0,this.onCloseModal();let t=Object.keys(this.selection);t.length>0?this.WeloOrderDocumentExporterApiService.exportOrders({ids:JSON.stringify(t),documentTypeIds:JSON.stringify(s)}).then(o=>{if(o){let e=document.createElement("a");e.href=window.URL.createObjectURL(o),e.download=o.filename,e.click(),this.createNotificationSuccess({title:this.$tc("global.default.success"),message:this.$t("welo-order-document-export.global.notification.success"),autoClose:!0})}else this.showErrorMessage(this.$t("welo-order-document-export.global.notification.no_document"),"Fehler");this.isLoading=!1}).catch(o=>{this.isLoading=!1,this.showErrorMessage(o)}):(this.isLoading=!1,this.showErrorMessage(this.$t("welo-order-document-export.global.notification.no_order")))},onOpenModal(){let s=Object.keys(this.selection);this.selectedIds=s,s.length>0?this.modalOpened=!0:this.showErrorMessage(this.$t("welo-order-document-export.global.notification.no_order"))},onCloseModal(){this.modalOpened=!1},showErrorMessage(s,t="Error"){this.createNotificationError({title:t,message:s,autoClose:!1})}}});})();
