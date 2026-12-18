(()=>{var o=Shopware.Classes.ApiService,l=class extends o{constructor(t,s,a="swag-security"){super(t,s,a)}getFixes(){return this.httpClient.get(`_action/${this.getApiBasePath()}/available-fixes`,{headers:this.getBasicHeaders({})}).then(o.handleResponse)}getUpdateStatus(){return this.httpClient.get(`_action/${this.getApiBasePath()}/update-status`,{headers:this.getBasicHeaders({})}).then(o.handleResponse)}saveValues(t,s){return this.httpClient.post(`_action/${this.getApiBasePath()}/save-config`,{config:t,currentPassword:s},{headers:this.getBasicHeaders({})}).then(o.handleResponse)}cacheClear(){return this.httpClient.delete(`_action/${this.getApiBasePath()}/clear-container-cache`,{headers:this.getBasicHeaders({})}).then(o.handleResponse)}};var c=class{isActive(t){return Shopware.Store.get("context").app.config.swagSecurity.includes(t)}};Shopware.Application.addServiceProvider("swagSecurityApi",e=>{let t=Shopware.Application.getContainer("init");return new l(t.httpClient,e.loginService)});Shopware.Application.addServiceProvider("swagSecurityState",()=>new c);var x="sw-app-integration-id";function y(e){if(!e||typeof e!="object")return e;let t={...e};return delete t.cacheKey,t}function p(e,t=new WeakSet){!e||typeof e!="object"||t.has(e)||(t.add(e),Object.keys(e).forEach(s=>{let a=e[s];if(s==="context"&&a&&typeof a=="object"){let r={...a};delete r.authToken,e[s]=r;return}p(a,t)}))}function k(e){let{search:t,get:s,clone:a,save:r,saveAll:d}=e,_=e.delete;return Object.assign(e,{async search(i,n,...g){let m=await t.call(e,i,y(n),...g);return p(m),m},async get(i,n,g,...m){let S=g instanceof Shopware.Data.Criteria?g:null,w=await s.call(e,i,y(n),S,...m);return p(w),w},async clone(...i){let n=await a.call(e,...i);return p(n),n},async save(...i){await r.call(e,...i)},async saveAll(...i){await d.call(e,...i)},async delete(...i){await _.call(e,...i)}})}if(Shopware.Service("swagSecurityState").isActive("GHSA-28fx-g7qc-7c24")){let e=Shopware.Service("repositoryFactory"),t=e.create.bind(e);e.create=(s,a,r)=>{let d=t(s,a,r);return r?.[x]?k(d):d}}var h=`{% block swag_security_update_banner %}
    <mt-banner
        v-if="banner"
        class="swag-security-update-banner"
        :variant="banner.variant"
        :title="$t(banner.titleKey)"
    >
        {% block swag_security_update_banner_message %}
            <p class="swag-security-update-banner__message">
                {{ $t(banner.messageKey, banner.messageParams) }}
            </p>
        {% endblock %}

        {% block swag_security_update_banner_vulnerabilities %}
            <template v-if="banner.vulnerabilitySummary">
                <p class="swag-security-update-banner__vulnerabilities-summary">
                    {{ $t(banner.vulnerabilitySummary.key, {
                        count: banner.vulnerabilitySummary.count,
                        severity: banner.vulnerabilitySummary.severityKey ? $t(banner.vulnerabilitySummary.severityKey) : '',
                    }, banner.vulnerabilitySummary.count) }}
                </p>

                <ul class="swag-security-update-banner__vulnerabilities">
                    <li
                        v-for="vulnerability in banner.vulnerabilitySummary.vulnerabilities"
                        :key="vulnerability.link"
                    >
                        <mt-link
                            as="a"
                            target="_blank"
                            type="external"
                            :href="vulnerability.link"
                        >
                            {{ vulnerability.summary }}
                        </mt-link>
                    </li>
                </ul>
            </template>
        {% endblock %}

        {% block swag_security_update_banner_actions %}
            <div
                v-if="banner.showUpdateButton"
                class="swag-security-update-banner__actions"
            >
                {% block swag_security_update_banner_actions_update %}
                    <mt-button
                        class="swag-security-update-banner__update-action"
                        variant="primary"
                        size="small"
                        @click="onUpdatePlugin"
                    >
                        {{ $t('swag-security-update-banner.updateButton') }}
                    </mt-button>
                {% endblock %}
            </div>
        {% endblock %}
    </mt-banner>
{% endblock %}
`;var u="swag-security-update-banner",b={warning:"attention",critical:"critical"};Shopware.Component.register("swag-security-update-banner",{template:h,inject:["swagSecurityApi","acl"],data(){return{status:null}},computed:{banner(){let e=this.status?.level;if(!Object.prototype.hasOwnProperty.call(b,e))return null;let t={variant:b[e],titleKey:`${u}.${e}.title`,messageKey:`${u}.${e}.message`,messageParams:{latestPluginVersion:this.status.latestPluginVersion??""},vulnerabilitySummary:null,showUpdateButton:this.acl.can("system.plugin_maintain")===!0};return e!=="critical"||(t.messageParams.coreVersion=this.status.latestCoreSecurityRelease??"",t.vulnerabilitySummary=this.getVulnerabilitySummary(this.status.vulnerabilities)),t}},created(){this.loadStatus()},methods:{async loadStatus(){try{this.status=await this.swagSecurityApi.getUpdateStatus()}catch{this.status=null}},getVulnerabilitySummary(e){let t=Array.isArray(e?.vulnerabilities)?e.vulnerabilities:[];if(t.length===0)return null;let s=e.highestSeverity?`${u}.severity.${e.highestSeverity}`:null;return{key:s?`${u}.critical.vulnerabilities`:`${u}.critical.vulnerabilitiesWithoutSeverity`,count:e.count??t.length,severityKey:s,vulnerabilities:t}},onUpdatePlugin(){this.$router.push({name:"sw.extension.my-extensions.listing.app"})}}});var f=`{% block sw_dashboard_index_content_intro_card %}
    {% block sw_dashboard_index_swag_security_update_banner %}
        <swag-security-update-banner />
    {% endblock %}

    {% parent %}
{% endblock %}
`;Shopware.Component.override("sw-dashboard-index",{template:f},9999);var v=`{% block sw_settings_security_index %}
    <sw-page class="sw-settings-security">
        {% block sw_settings_security_search_bar %}
            <template #search-bar>
                <sw-search-bar />
            </template>
        {% endblock %}

        {% block sw_settings_security_smart_bar_header %}
            <template #smart-bar-header>
                {% block sw_settings_security_smart_bar_header_title %}
                    <h2>
                        {% block sw_settings_security_smart_bar_header_title_text %}
                            <span>{{ $tc('sw-settings.index.title') }}</span>

                            <mt-icon
                                name="regular-chevron-right-xs"
                                size="12px"
                            />

                            <span>{{ $tc('sw-settings-security.general.textHeadline') }}</span>
                        {% endblock %}
                    </h2>
                {% endblock %}
            </template>
        {% endblock %}

        {% block sw_settings_security_smart_bar_actions %}
            <template #smart-bar-actions>
                {% block sw_settings_security_actions_save %}
                    <mt-button
                        v-if="fixes?.availableFixes?.length > 0"
                        class="sw-settings-security__save-action"
                        :is-loading="isLoading"
                        variant="primary"
                        @click="onSave"
                    >
                        {{ $tc('sw-settings-security.general.buttonSave') }}
                    </mt-button>
                {% endblock %}
            </template>
        {% endblock %}

        {% block sw_settings_security_content %}
            <template #content>
                <sw-card-view
                    v-if="isLoading || fixes?.availableFixes?.length > 0"
                    class="sw-settings-security__card"
                >
                    <mt-card
                        :title="$tc('sw-settings-security.general.cardTitle')"
                        :is-loading="isLoading"
                    >
                        <mt-banner variant="attention">
                            {{ $tc('sw-settings-security.general.alert') }}
                        </mt-banner>

                        <template
                            v-for="fix in fixes.availableFixes"
                            :key="fix"
                        >
                            <div class="sw-settings-security__fix">
                                <mt-switch
                                    v-model="config[fix]"
                                    class="sw-settings-security__fix-checkbox"
                                    :name="fix"
                                    :label="$tc('sw-settings-security.fixes.' + fix + '.label')"
                                />

                                <div
                                    v-if="$te('sw-settings-security.fixes.' + fix + '.link')"
                                    class="sw-settings-security__fix-actions"
                                >
                                    <mt-link
                                        as="a"
                                        target="_blank"
                                        type="external"
                                        :href="$tc('sw-settings-security.fixes.' + fix + '.link')"
                                    >
                                        {{ $tc('sw-settings-security.general.advisoryLink') }}
                                    </mt-link>
                                </div>
                            </div>
                        </template>
                    </mt-card>
                </sw-card-view>

                <div
                    v-else
                    class="sw-settings-security__no-fixes-container"
                >
                    <mt-empty-state
                        class="sw-settings-security__no-fixes"
                        icon="regular-lock"
                        :headline="$tc('sw-settings-security.general.noFixesTitle')"
                        :description="$tc('sw-settings-security.general.noFixesDescription')"
                        centered
                    />
                </div>

                <sw-modal
                    v-if="confirmPasswordModal"
                    class="sw-settings-user-detail__confirm-password-modal"
                    :title="$tc('sw-settings-security.modal.placeholderConfirmWithPassword')"
                    variant="small"
                    @modal-close="onCloseConfirmPasswordModal"
                >
                    <mt-password-field
                        v-model="confirmPassword"
                        class="sw-settings-user-detail__confirm-password"
                        required
                        name="sw-field--confirm-password"
                        :label="$tc('sw-settings-security.modal.labelConfirmWithPassword')"
                        :placeholder="$tc('sw-settings-security.modal.enterPassword')"
                    />

                    <template #modal-footer>
                        <mt-button
                            :disabled="isLoading"
                            size="small"
                            @click="onCloseConfirmPasswordModal"
                        >
                            {{ $tc('sw-settings-security.modal.labelButtonCancel') }}
                        </mt-button>

                        <mt-button
                            variant="primary"
                            :disabled="!confirmPassword"
                            :is-loading="isLoading"
                            size="small"
                            @click="onVerifiedSave"
                        >
                            {{ $tc('sw-settings-security.modal.labelButtonConfirm') }}
                        </mt-button>
                    </template>
                </sw-modal>
            </template>
        {% endblock %}
    </sw-page>
{% endblock %}
`;Shopware.Component.register("sw-settings-security-view",{template:v,mixins:[Shopware.Mixin.getByName("notification")],inject:["swagSecurityApi"],data(){return{isLoading:!1,confirmPasswordModal:!1,confirmPassword:"",config:{},fixes:[]}},async created(){await this.fetchFixes()},methods:{async fetchFixes(){this.isLoading=!0;try{this.fixes=await this.swagSecurityApi.getFixes(),this.config=this.fixes.availableFixes.reduce((e,t)=>(e[t]=this.fixes.activeFixes.includes(t),e),{})}catch{this.createNotificationError({message:this.$tc("sw-settings-security.notification.fetchErrorMessage")})}finally{this.isLoading=!1}},async onVerifiedSave(){this.isLoading=!0;try{await this.swagSecurityApi.saveValues(this.config,this.confirmPassword),this.confirmPasswordModal=!1,this.confirmPassword="",await this.swagSecurityApi.cacheClear(),await this.fetchFixes()}catch{this.createNotificationError({title:this.$tc("sw-settings-security.notification.passwordErrorTitle"),message:this.$tc("sw-settings-security.notification.passwordErrorMessage")})}finally{this.isLoading=!1}},onCloseConfirmPasswordModal(){this.confirmPasswordModal=!1,this.confirmPassword=""},onSave(){this.confirmPasswordModal=!0}}});Shopware.Module.register("sw-settings-security",{type:"plugin",name:"settings-security",title:"sw-settings-security.general.mainMenuItemGeneral",description:"sw-settings-security.general.description",version:"1.0.0",targetVersion:"1.0.0",color:"var(--color-icon-secondary-default)",icon:"regular-cog",favicon:"icon-module-settings.png",routes:{index:{component:"sw-settings-security-view",path:"index",meta:{parentPath:"sw.settings.index",privilege:"admin"}}},settingsItem:[{group:"plugins",to:"sw.settings.security.index",icon:"regular-shield",name:"sw-settings-security.general.mainMenuItemGeneral"}]});Shopware.Service("swagSecurityState").isActive("GHSA-xvhc-gm7j-mhmc")&&Shopware.Component.override("sw-media-upload-v2",{methods:{handleMediaServiceUploadEvent(e){this.$super("handleMediaServiceUploadEvent",e),e.action==="media-upload-fail"&&this.createNotificationError({title:this.$t("global.default.error"),message:this.getUploadFailureMessage(e.payload)})},getUploadFailureMessage(e){let t=e?.error?.response?.data?.errors?.[0]?.detail;return typeof t=="string"&&t.length>0?t:this.$t("global.sw-media-upload-v2.notification.failure.message")}}});Shopware.Service("swagSecurityState").isActive("GHSA-9h6w-p6cr-fqx4")&&Shopware.Component.override("swag-paypal-onboarding-button",{methods:{completeOnboarding(){}}},Number.MAX_SAFE_INTEGER);if(Shopware.Service("swagSecurityState").isActive("GHSA-297q-7w28-fxwf")){let e=/^[A-Za-z0-9-]{1,64}$/;["sw-order-detail-details","sw-order-user-card"].forEach(t=>{Shopware.Component.override(t,{computed:{payPalResourceId(){let s=this.transaction?.customFields?.swag_paypal_resource_id;return typeof s=="string"&&e.test(s)?s:null}}},Number.MAX_SAFE_INTEGER)})}})();
