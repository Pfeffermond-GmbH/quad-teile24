import template from './sw-cms-block-zen-animation-config.html.twig';
import './sw-cms-block-zen-animation-config.scss';
import { ANIMATION_OPTIONS } from '../../../constant/animation-options';

const { Component } = Shopware;
const registry = Component.getComponentRegistry();

// prevent registering the component multiple times if multiple zenit themes are installed
if (!registry.has('sw-cms-block-zen-animation-config')) {
    Shopware.Component.register('sw-cms-block-zen-animation-config', {
        template,

        props: {
            block: {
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
            block: {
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
                if (!this.block.customFields) {
                    this.block.customFields = {};
                }

                if (!this.block.customFields.zen_cms_block_config) {
                    this.block.customFields.zen_cms_block_config = {};
                }

                if (!this.block.customFields.zen_cms_block_config.animation) {
                    this.block.customFields.zen_cms_block_config.animation = {
                        type: '',
                        duration: null,
                        delay: null,
                        offset: 0,
                        once: true,
                    };
                }

                if (this.block.customFields.zen_cms_block_config.scrollOverlay === undefined) {
                    this.block.customFields.zen_cms_block_config.scrollOverlay = false;
                }
            },

            onChangeAnimationType() {
                if (this.block.customFields.zen_cms_block_config.animation.type) {
                    this.block.customFields.zen_cms_block_config.scrollOverlay = false;
                }
            },
        },

        computed: {
            isAnimationTypeEmpty() {
                return !this.block?.customFields?.zen_cms_block_config?.animation?.type;
            },

            scrollOverlayDisabled() {
                const animation = this.block?.customFields?.zen_cms_block_config?.animation;

                return !!animation?.type;
            },

            animationOptions() {
                return ANIMATION_OPTIONS;
            }
        }
    });
}
