import template from './sw-cms-sidebar-clipboard.html.twig';
import '../sw-cms-sidebar/sw-cms-sidebar.scss';
import { zenBuildBlockClipboardData, zenApplyTranslationsToEntity } from '../../../../../utility/zen-cms-slot-translations.util';

const { Component, Mixin } = Shopware;
const registry = Component.getComponentRegistry();
const { cloneDeep } = Shopware.Utils.object;

// prevent register override multiple times if multiple zenit themes or the clipboard plugin are installed
if (!registry.has('zen-cms-sidebar-clipboard-override')) {
    Component.register('zen-cms-sidebar-clipboard-override', {});

    Component.override('sw-cms-sidebar', {
        template,

        inject: ['repositoryFactory'],

        mixins: [
            Mixin.getByName('notification'),
            Mixin.getByName('cms-state'),
        ],

        computed: {
            assetFilter() {
                return Shopware.Filter.getByName('asset');
            },

            zenClipboardBlocks() {
                return Shopware.Store.get('zenCmsClipboard').blocks;
            },

            zenHasBlockInClipboard() {
                return this.zenClipboardBlocks.length > 0;
            },

            zenSelectedBlockCopyDisabled() {
                if (!this.selectedBlock) {
                    return true;
                }

                // this.cmsBlocks comes from the cms-state mixin (block-type registry)
                // Not copyable when the block is locked to the page (not deletable)
                const blockConfig = this.cmsBlocks?.[this.selectedBlock.type];
                return blockConfig?.removable === false;
            },

            zenBlockRepository() {
                return this.repositoryFactory.create('cms_block');
            },

            zenSlotRepository() {
                return this.repositoryFactory.create('cms_slot');
            },
        },

        created() {
            Shopware.Store.get('zenCmsClipboard').hydrate();
        },

        methods: {
            zenBlockLabel(block) {
                if (block.name) {
                    return block.name;
                }

                const label = this.cmsBlocks?.[block.type]?.label;
                if (label && this.$te(label)) {
                    return this.$tc(label);
                }

                return block.type
                    .replace(/^zen-/, '')
                    .split('-')
                    .map(w => w.charAt(0).toUpperCase() + w.slice(1))
                    .join(' ');
            },

            zenBlockDragConfig(block) {
                return {
                    dragGroup: 'cms-stage',
                    data: { zenClipboardBlock: block },
                    onDrop: this.onZenClipboardBlockDrop.bind(this),
                };
            },

            onZenClipboardBlockDrop(dragData, dropData) {
                const copied = dragData.zenClipboardBlock;
                if (!copied || !dropData || dropData.dropIndex < 0 || !dropData.section) {
                    return;
                }

                // @zenit - guard against a stale pre-multi-language clipboard entry left over in sessionStorage
                if (copied.slots.some(s => !s.translations)) {
                    return;
                }

                const { section, dropIndex, sectionPosition } = dropData;

                const newBlock = this.zenBlockRepository.create();
                newBlock.type = copied.type;
                newBlock.sectionId = section.id;
                newBlock.sectionPosition = sectionPosition || 'main';
                newBlock.position = dropIndex;
                newBlock.marginTop = copied.marginTop;
                newBlock.marginBottom = copied.marginBottom;
                newBlock.marginLeft = copied.marginLeft;
                newBlock.marginRight = copied.marginRight;
                newBlock.backgroundColor = copied.backgroundColor;
                newBlock.backgroundMediaId = copied.backgroundMediaId;
                newBlock.backgroundMediaMode = copied.backgroundMediaMode;
                newBlock.cssClass = copied.cssClass;
                newBlock.customFields = cloneDeep(copied.customFields);
                newBlock.visibility = cloneDeep(copied.visibility) || {
                    desktop: true,
                    tablet: true,
                    mobile: true,
                };

                // @zenit - paste the override for the currently active admin language if one was copied, else fall back to the language active when copying; remaining languages are carried onto newSlot.translations and persist on the next page save
                const currentLanguageId = Shopware.Context.api.languageId;

                copied.slots.forEach(copiedSlot => {
                    const newSlot = this.zenSlotRepository.create();
                    newSlot.blockId = newBlock.id;
                    newSlot.slot = copiedSlot.slot;
                    newSlot.type = copiedSlot.type;

                    const activeOverride = copiedSlot.translations[currentLanguageId]
                        ?? copiedSlot.translations[copiedSlot.primaryLanguageId];

                    newSlot.config = cloneDeep(activeOverride.config);
                    newSlot.data = cloneDeep(copiedSlot.data);
                    newSlot.customFields = cloneDeep(activeOverride.customFields);

                    zenApplyTranslationsToEntity(
                        this.repositoryFactory,
                        newSlot,
                        Shopware.Context.api,
                        copiedSlot.translations,
                        currentLanguageId,
                    );

                    newBlock.slots.add(newSlot);
                });

                section.blocks.splice(dropIndex, 0, newBlock);
                section.blocks.forEach((b, index) => { b.position = index; });

                this.$emit('block-stage-drop');
            },

            async onZenCopySelectedBlock() {
                if (!this.selectedBlock) {
                    return;
                }

                Shopware.Store.get('zenCmsClipboard').storeBlock(
                    await zenBuildBlockClipboardData(this.repositoryFactory, this.selectedBlock),
                );

                this.createNotificationSuccess({
                    message: this.$tc('zen-theme-horizon.cms.clipboard.block.copySuccess'),
                });
            },

            onZenRemoveBlockFromClipboard(index) {
                Shopware.Store.get('zenCmsClipboard').removeBlock(index);
            },
        },
    });
}
