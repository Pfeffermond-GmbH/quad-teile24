import template from './sw-cms-slot.html.twig';
import './sw-cms-slot.scss';
import { zenFetchSlotTranslations, zenApplyTranslationsToEntity } from '../../../../../utility/zen-cms-slot-translations.util';

const { Component, Mixin } = Shopware;
const registry = Component.getComponentRegistry();
const { cloneDeep } = Shopware.Utils.object;

// prevent register override multiple times if multiple zenit themes are installed
if (!registry.has('zen-cms-slot-clipboard-override')) {
    Component.register('zen-cms-slot-clipboard-override', {});

    Component.override('sw-cms-slot', {
        template,

        inject: [
            'cmsService',
            'repositoryFactory',
        ],

        mixins: [
            Mixin.getByName('notification'),
        ],

        computed: {
            assetFilter() {
                return Shopware.Filter.getByName('asset');
            },

            zenCanPasteSlot() {
                const copied = Shopware.Store.get('zenCmsClipboard').slot;
                if (!copied || this.element?.locked) {
                    return false;
                }

                if (this.elementConfig?.removable === false && copied.type !== this.element.type) {
                    return false;
                }

                const copiedConfig = this.cmsService.getCmsElementConfigByName(copied.type);
                if (copiedConfig?.removable === false && copied.type !== this.element.type) {
                    return false;
                }

                if (this.cmsElements) {
                    return copied.type in this.cmsElements;
                }

                return !!copiedConfig;
            },

            zenClipboardElementConfig() {
                const copied = Shopware.Store.get('zenCmsClipboard').slot;
                if (!copied) {
                    return null;
                }
                return this.cmsService.getCmsElementConfigByName(copied.type) || null;
            },
        },

        created() {
            Shopware.Store.get('zenCmsClipboard').hydrate();
        },

        methods: {
            async onZenCopySlot() {
                if (this.element?.locked) {
                    return;
                }

                // @zenit - gather every language that currently has an override, not just the active admin language
                const currentLanguageId = Shopware.Context.api.languageId;
                const translations = await zenFetchSlotTranslations(this.repositoryFactory, this.element.id);
                translations[currentLanguageId] = {
                    config: cloneDeep(this.element.config),
                    customFields: cloneDeep(this.element.customFields),
                };

                Shopware.Store.get('zenCmsClipboard').storeSlot({
                    type: this.element.type,
                    data: cloneDeep(this.element.data),
                    translations,
                    primaryLanguageId: currentLanguageId,
                });

                this.createNotificationSuccess({
                    message: this.$tc('zen-theme-horizon.cms.clipboard.slot.copySuccess'),
                });
            },

            onZenPasteSlot() {
                const copied = Shopware.Store.get('zenCmsClipboard').slot;
                if (!copied || !copied.translations || !this.zenCanPasteSlot) {
                    return;
                }

                // @zenit - use the override for the currently active admin language if one was copied, else fall back to the language that was active when copying
                const currentLanguageId = Shopware.Context.api.languageId;
                const activeOverride = copied.translations[currentLanguageId] ?? copied.translations[copied.primaryLanguageId];

                if (!activeOverride) {
                    return;
                }

                this.element.type = copied.type;
                this.element.config = cloneDeep(activeOverride.config);
                this.element.data = cloneDeep(copied.data);
                this.element.customFields = cloneDeep(activeOverride.customFields);
                this.showElementSelection = false;

                // @zenit - carry the remaining copied languages onto the entity; they persist on the next page save
                zenApplyTranslationsToEntity(
                    this.repositoryFactory,
                    this.element,
                    Shopware.Context.api,
                    copied.translations,
                    currentLanguageId,
                );

                this.createNotificationSuccess({
                    message: this.$tc('zen-theme-horizon.cms.clipboard.slot.pasteSuccess'),
                });
            },
        },
    });
}
