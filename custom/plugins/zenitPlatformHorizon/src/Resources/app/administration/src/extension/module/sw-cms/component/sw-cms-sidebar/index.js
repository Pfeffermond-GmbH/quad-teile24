import template from './sw-cms-sidebar.html.twig';
import './sw-cms-sidebar.scss';

const { Component, Mixin } = Shopware;
const registry = Component.getComponentRegistry();

// prevent register override multiple times if multiple zenit themes are installed
if (!registry.has('zen-cms-sidebar-zen-animation-override')) {
    Component.register('zen-cms-sidebar-zen-animation-override', {});

    Component.override('sw-cms-sidebar', {
        template,

        mixins: [
            Mixin.getByName('cms-state'),
        ],

        computed: {
            assetFilter() {
                return Shopware.Filter.getByName('asset');
            },

            cmsBlocksBySelectedBlockCategory() {
                const ownBlocks = this.$super('cmsBlocksBySelectedBlockCategory');

                // blocks with "zenAdditionalCategories" come first in these categories
                const additionalBlocks = Object.values(this.cmsBlocks).filter((block) => {
                    return block
                        && !block.hidden
                        && !ownBlocks.includes(block)
                        && block.zenAdditionalCategories?.includes(this.currentBlockCategory);
                });
                const blocks = [...additionalBlocks, ...ownBlocks];

                // the code element renders Twig on the server, only users with the permission may add it
                if (Shopware.Service('acl').can('zen.cms_twig_code')) {
                    return blocks;
                }

                return blocks.filter((block) => block.name !== 'zen-code');
            },
        },
    });
}