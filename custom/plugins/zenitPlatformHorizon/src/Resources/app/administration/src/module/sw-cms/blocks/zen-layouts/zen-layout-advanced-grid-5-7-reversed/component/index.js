import template from './sw-cms-block-zen-layout-advanced-grid-5-7-reversed.html.twig';
import './sw-cms-block-zen-layout-advanced-grid-5-7-reversed.scss';

const { Component } = Shopware;

Component.register('sw-cms-block-zen-layout-advanced-grid-5-7-reversed', {
    template,

    created() {
        let $parent = this.$parent;

        while ($parent.block === undefined) {
            $parent = $parent.$parent;
        }

        $parent.block.isZenHorizonBlock = true;

        if (!$parent.block.customFields) {
            $parent.block.customFields = {};
        }
    },

    computed: {
        style() {
            let $parent = this.$parent;

            while ($parent.block === undefined) {
                $parent = $parent.$parent;
            }

            const gap = $parent.block.customFields?.zen_cms_block_config?.grid?.gap;

            if (gap) {
                return { gridGap: gap };
            }
        }
    }
});
