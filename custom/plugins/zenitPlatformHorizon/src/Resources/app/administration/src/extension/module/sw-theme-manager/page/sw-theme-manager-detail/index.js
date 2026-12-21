import template from './sw-theme-manager-detail.html.twig';
import './sw-theme-manager-detail.scss';
import { zenThemeDetectionData, zenThemeDetectionComputed, zenThemeDetectionMethods } from './mixin/zen-theme-detection.mixin';
import { zenTocData, zenTocMethods } from './mixin/zen-toc.mixin';
import { zenSearchSpotlightData, zenSearchSpotlightComputed, zenSearchSpotlightMethods } from './mixin/zen-search-spotlight.mixin';
import { zenSavePositionMethods } from './mixin/zen-save-position.mixin';
import { zenThemeStructureMethods } from './mixin/zen-theme-structure.mixin';
import { zenThemeLinksComputed, zenThemeLinksMethods } from './mixin/zen-theme-links.mixin';
import { zenDocLinkMethods } from './mixin/zen-doc-link.mixin';
import {
    zenBuildFieldBadgeCss,
    zenStripFieldLabelBadgeMarkers,
} from '../../../../../utility/zen-theme-field-badges.util';

const {Component} = Shopware;
const registry = Component.getComponentRegistry();

// prevent registering this multiple times if multiple zenit themes are installed - the template
// blocks would otherwise be rendered once per theme
if (!registry.has('zen-theme-manager-detail-override')) {
    Component.register('zen-theme-manager-detail-override', {});

    Component.override('sw-theme-manager-detail', {
        template,

        data() {
            return {
                ...zenThemeDetectionData(),
                ...zenTocData(),
                ...zenSearchSpotlightData(),

                wizardAutoOpenHandled: false,
                wizardPromoOpen: false,

                plugin: null,
                structuredThemeFields: {},
            }
        },

        computed: {
            ...zenThemeDetectionComputed,
            ...zenSearchSpotlightComputed,
            ...zenThemeLinksComputed,

            hasContent() {
                return Object.values(this.structuredThemeFields).length > 0 && !this.isLoading;
            },

            assetFilter() {
                return Shopware.Filter.getByName('asset');
            },

            inAppPurchaseCheckout() {
                return Shopware.Store.get('inAppPurchaseCheckout');
            },

            // an untouched theme has no configValues at all
            hasThemeBeenConfigured() {
                return !!this.theme?.configValues && Object.keys(this.theme.configValues).length > 0;
            },

            zenFieldBadgeCss() {
                return zenBuildFieldBadgeCss(
                    this.structuredThemeFields?.tabs,
                    field => this.zenGetRawFieldLabel(field),
                );
            }
        },

        watch: {
            theme: {
                immediate: true,
                handler(newTheme) {
                    this.loadZenThemeAncestorNames(newTheme);
                }
            },

            // the admin menu only opens the entry of this theme
            zenThemeRouteKey: {
                handler(value) {
                    Shopware.Store.get('zenThemeMenu').openThemeKey = value;
                },
                immediate: true,
            },

            isZenTheme(value) {
                this.setZenPageClasses();

                // child themes are only detected once their parents are loaded, which can be after the content
                if (value && this.hasContent) {
                    this.replaceText();
                    this.zenStripFieldLabels();
                    this.maybeAutoOpenWizard();
                }
            },

            isZenBaseTheme() {
                this.setZenPageClasses();
            },

            zenFieldBadgeCss(value) {
                if (this.zenFieldBadgeStyle) {
                    this.zenFieldBadgeStyle.textContent = value;
                }
            },

            hasContent(newVal) {
                if (newVal) {
                    this.sortTabs();
                    this.sortSections();

                    if (this.isZenTheme) {
                        this.replaceText();
                        this.zenStripFieldLabels();
                    }

                    this.maybeAutoOpenWizard();
                    this.handleZenSearchNavigation();
                    this.zenRestoreSavePosition();
                }
            },

            shouldShowContent(newValue) {
                if (newValue) {
                    this.waitForDOMToUpdate();
                }
            },

            // re-triggers the jump when another search result is clicked while this page is already open
            zenSearchJumpKey(value) {
                if (value && this.hasContent) {
                    this.handleZenSearchNavigation();
                }
            },

            // search should only search the selected theme configurations
            themeId: {
                handler(value) {
                    Shopware.Service('searchTypeService').upsertType('theme_config', { themeId: value || null });
                },
                immediate: true,
            },
        },

        mounted() {
            this.setZenPageClasses();

            // the guard keeps it to one stylesheet when several zenit themes override this component,
            // as all their mounted() hooks run on the same instance
            if (!this.zenFieldBadgeStyle) {
                this.zenFieldBadgeStyle = document.createElement('style');
                this.zenFieldBadgeStyle.textContent = this.zenFieldBadgeCss;
                document.head.appendChild(this.zenFieldBadgeStyle);
            }
        },

        unmounted() {
            Shopware.Service('searchTypeService').upsertType('theme_config', { themeId: null });
            Shopware.Store.get('zenThemeMenu').openThemeKey = null;
            this.removeZenSpotlight(true);

            this.zenTocDetach();

            this.zenFieldBadgeStyle?.remove();
            this.zenFieldBadgeStyle = null;
        },

        methods: {
            ...zenThemeDetectionMethods,
            ...zenTocMethods,
            ...zenSearchSpotlightMethods,
            ...zenSavePositionMethods,
            ...zenThemeStructureMethods,
            ...zenThemeLinksMethods,
            ...zenDocLinkMethods,

            onSaveTheme(clean = false) {
                this.zenStoreSavePosition();

                return this.$super('onSaveTheme', clean);
            },

            onChangeTab(activeTab = null) {
                this.$super('onChangeTab', activeTab);

                this.waitForDOMToUpdate();
            },

            maybeAutoOpenWizard() {
                if (
                    this.wizardAutoOpenHandled
                    || !this.isZenTheme
                    || this.hasThemeBeenConfigured
                    || this.zenSearchJumpKey
                ) {
                    return;
                }

                this.wizardAutoOpenHandled = true;

                // shown once per theme and browser
                const key = `zenWizardPromoShown:${this.themeId}`;

                try {
                    if (localStorage.getItem(key)) {
                        return;
                    }

                    localStorage.setItem(key, '1');
                } catch (error) {
                    // storage blocked: show it, it cannot be remembered
                }

                this.wizardPromoOpen = true;
            },

            openWizardPromo() {
                this.wizardPromoOpen = true;
            },

            closeWizardPromo() {
                this.wizardPromoOpen = false;
            },

            startWizardFromPromo() {
                this.wizardPromoOpen = false;
                this.openWizard();
            },

            openWizard() {
                // this override is only registered once, so the wizard of the opened theme is resolved at runtime
                const name = this.zenThemeRouteKey
                    ? `zen.theme.${this.zenThemeRouteKey}.wizard.index`
                    : 'zen.theme.horizon.wizard.index';

                this.$router.push({ name, query: { themeId: this.themeId } });
            },

            getFieldLabel(field, fieldName) {
                return zenStripFieldLabelBadgeMarkers(this.$super('getFieldLabel', field, fieldName));
            },

            // label including its badge markers
            // @deprecated tag:v6.8.0 - remove the field.zenRawLabel and field.label fallbacks, added because of
            // backwards compatibility - getSnippet() only exists in newer Shopware 6.7 versions
            zenGetRawFieldLabel(field) {
                if (field.zenRawLabel !== undefined) {
                    return field.zenRawLabel;
                }

                return typeof this.getSnippet === 'function'
                    ? this.getSnippet(field.labelSnippetKey, field.label)
                    : field.label;
            },

            // @deprecated tag:v6.8.0 - remove together with its calls, added because of backwards compatibility -
            // without getSnippet() the template doesn't call getFieldLabel(), so the markers are
            // stripped from field.label itself - the raw label is kept for zenFieldBadgeCss
            zenStripFieldLabels() {
                if (typeof this.getSnippet === 'function') {
                    return;
                }

                for (const tab of Object.values(this.structuredThemeFields.tabs ?? {})) {
                    for (const block of Object.values(tab.blocks ?? {})) {
                        for (const section of Object.values(block.sections ?? {})) {
                            for (const field of Object.values(section.fields ?? {})) {
                                if (field.zenRawLabel !== undefined) {
                                    continue;
                                }

                                field.zenRawLabel = field.label;
                                field.label = zenStripFieldLabelBadgeMarkers(field.label);
                            }
                        }
                    }
                }
            },

            // switch/checkbox fields render their label themselves (via getBind()'s config.label),
            // bypassing getFieldLabel() entirely - see Core's isFieldHandlingLabelAndHelpText()
            getBind(field, inheritance = null, inheritedValue = null) {
                const bind = this.$super('getBind', field, inheritance, inheritedValue);

                bind.config.label = zenStripFieldLabelBadgeMarkers(bind.config.label);

                return bind;
            },
        },
    });
}
