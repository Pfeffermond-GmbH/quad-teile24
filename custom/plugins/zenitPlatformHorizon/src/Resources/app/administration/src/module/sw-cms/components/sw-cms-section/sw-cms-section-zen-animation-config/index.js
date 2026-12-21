import template from './sw-cms-section-zen-animation-config.html.twig';
import './sw-cms-section-zen-animation-config.scss';
import { ANIMATION_OPTIONS } from '../../../constant/animation-options';

const { Component } = Shopware;
const registry = Component.getComponentRegistry();

// prevent registering the component multiple times if multiple zenit themes are installed
if (!registry.has('sw-cms-section-zen-animation-config')) {
    Shopware.Component.register('sw-cms-section-zen-animation-config', {
        template,

        props: {
            section: {
                type: Object,
                required: true,
            },
        },

        data() {
            return {
                showAnimationAdvancedModal: false,
            };
        },

        watch: {
            section: {
                immediate: true,
                handler() {
                    this.initDefaults();
                }
            }
        },

        created() {
            this.initDefaults();
        },

        methods: {
            initDefaults() {
                if (!this.section.customFields) {
                    this.section.customFields = {};
                }

                if (!this.section.customFields.zen_cms_section_config) {
                    this.section.customFields.zen_cms_section_config = {};
                }

                if (!this.section.customFields.zen_cms_section_config.animation) {
                    this.section.customFields.zen_cms_section_config.animation = {
                        type: '',
                        duration: null,
                        delay: null,
                        offset: 0,
                        once: true,
                    };
                }

                if (this.section.customFields.zen_cms_section_config.scrollOverlay === undefined) {
                    this.section.customFields.zen_cms_section_config.scrollOverlay = false;
                }
            },

            onChangeAnimationType() {
                if (this.section.customFields.zen_cms_section_config.animation.type) {
                    this.section.customFields.zen_cms_section_config.scrollOverlay = false;
                }
            },
        },

        computed: {
            isAnimationTypeEmpty() {
                return !this.section?.customFields?.zen_cms_section_config?.animation?.type;
            },

            scrollOverlayDisabled() {
                const animation = this.section?.customFields?.zen_cms_section_config?.animation;

                return !!animation?.type;
            },

            animationOptions() {
                return ANIMATION_OPTIONS;
            }
        }
    });
}
