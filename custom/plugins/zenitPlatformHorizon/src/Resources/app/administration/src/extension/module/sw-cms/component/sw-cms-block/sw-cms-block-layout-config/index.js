import template from './sw-cms-block-layout-config.html.twig';

const { Component } = Shopware;

Component.override('sw-cms-block-layout-config', {
    template,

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

            if (!this.block.customFields.zen_cms_block_config.grid) {
                this.block.customFields.zen_cms_block_config.grid = {
                    gap: null,
                };
            }

        }
    },
});
