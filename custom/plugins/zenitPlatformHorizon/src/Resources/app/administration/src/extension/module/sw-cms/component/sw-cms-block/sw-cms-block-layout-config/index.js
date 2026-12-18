import template from './sw-cms-block-layout-config.html.twig';

const { Component } = Shopware;

Component.override('sw-cms-block-layout-config', {
    template,

    created() {
        if (!this.block.customFields) {
            this.block.customFields = {};
        }
    }
});
