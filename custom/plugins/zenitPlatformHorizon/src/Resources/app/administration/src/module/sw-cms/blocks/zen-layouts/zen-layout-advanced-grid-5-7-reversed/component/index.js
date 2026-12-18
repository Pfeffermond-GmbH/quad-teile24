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

            if ($parent.block.customFields && $parent.block.customFields.zenit_grid_gap) {
                return {gridGap: $parent.block.customFields.zenit_grid_gap}
            }
        }
    }
});
