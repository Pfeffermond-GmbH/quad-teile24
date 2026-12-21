const { Criteria, EntityCollection } = Shopware.Data;
const { cloneDeep } = Shopware.Utils.object;

/**
 * Reads all persisted `cms_slot_translation` rows for the given slots in one request,
 * keyed by slotId, then languageId. Slots that aren't persisted yet have no entry.
 *
 * @param {Object} repositoryFactory
 * @param {string[]} slotIds
 * @return {Promise<Object<string, Object<string, {config: Object, customFields: Object}>>>}
 */
export async function zenFetchSlotTranslationsBulk(repositoryFactory, slotIds) {
    const result = {};

    if (!slotIds.length) {
        return result;
    }

    const translationRepository = repositoryFactory.create('cms_slot_translation');
    const criteria = new Criteria(1, 500);
    criteria.addFilter(Criteria.equalsAny('cmsSlotId', slotIds));

    let translations;
    try {
        translations = await translationRepository.search(criteria, Shopware.Context.api);
    } catch (e) {
        // slots have no DB rows yet (unsaved page) - nothing to fetch
        return result;
    }

    translations.forEach((translation) => {
        result[translation.cmsSlotId] ??= {};
        result[translation.cmsSlotId][translation.languageId] = {
            config: cloneDeep(translation.config),
            customFields: cloneDeep(translation.customFields),
        };
    });

    return result;
}

/**
 * Reads all persisted `cms_slot_translation` rows for a slot, keyed by languageId.
 * Returns {} for a slot that isn't persisted yet (no id) or has no translations.
 *
 * @param {Object} repositoryFactory
 * @param {string|null} slotId
 * @return {Promise<Object<string, {config: Object, customFields: Object}>>}
 */
export async function zenFetchSlotTranslations(repositoryFactory, slotId) {
    if (!slotId) {
        return {};
    }

    const bySlot = await zenFetchSlotTranslationsBulk(repositoryFactory, [slotId]);

    return bySlot[slotId] ?? {};
}

/**
 * Builds the clipboard payload for a cms_block, including every language override per slot
 * (not just the active admin language).
 *
 * @param {Object} repositoryFactory
 * @param {Object} block - a cms_block entity
 * @return {Promise<Object>}
 */
export async function zenBuildBlockClipboardData(repositoryFactory, block) {
    const currentLanguageId = Shopware.Context.api.languageId;
    const translationsBySlot = await zenFetchSlotTranslationsBulk(
        repositoryFactory,
        block.slots.map((slot) => slot.id).filter(Boolean),
    );

    const slots = block.slots.map((slot) => ({
        slot: slot.slot,
        type: slot.type,
        data: cloneDeep(slot.data),
        translations: {
            ...translationsBySlot[slot.id],
            [currentLanguageId]: {
                config: cloneDeep(slot.config),
                customFields: cloneDeep(slot.customFields),
            },
        },
        primaryLanguageId: currentLanguageId,
    }));

    return {
        name: block.name || null,
        type: block.type,
        sectionPosition: block.sectionPosition,
        marginTop: block.marginTop,
        marginBottom: block.marginBottom,
        marginLeft: block.marginLeft,
        marginRight: block.marginRight,
        backgroundColor: block.backgroundColor,
        backgroundMediaId: block.backgroundMediaId,
        backgroundMediaMode: block.backgroundMediaMode,
        cssClass: block.cssClass,
        visibility: cloneDeep(block.visibility),
        customFields: cloneDeep(block.customFields),
        slots,
    };
}

/**
 * Writes a { languageId: { config, customFields } } map onto a cms_slot entity's
 * `translations` association, skipping `excludeLanguageId` (that one is handled
 * via the entity's own top-level translated fields instead). Mutates the entity
 * in place; the actual DB write happens on the next regular CMS page save.
 *
 * @param {Object} repositoryFactory
 * @param {Object} entity - a cms_slot entity (existing or freshly created)
 * @param {Object} context - Shopware.Context.api
 * @param {Object} translations
 * @param {string} excludeLanguageId
 */
export function zenApplyTranslationsToEntity(repositoryFactory, entity, context, translations, excludeLanguageId) {
    if (!translations) {
        return;
    }

    const languageIds = Object.keys(translations).filter((id) => id !== excludeLanguageId);
    if (languageIds.length === 0) {
        return;
    }

    const translationRepository = repositoryFactory.create('cms_slot_translation');

    if (!entity.translations || typeof entity.translations.add !== 'function') {
        entity.translations = new EntityCollection(translationRepository.route, 'cms_slot_translation', context);
    }

    languageIds.forEach((languageId) => {
        const existing = entity.translations.find((t) => t.languageId === languageId);
        if (existing) {
            entity.translations.remove(existing.id);
        }

        const translationEntity = translationRepository.create(context);
        translationEntity.cmsSlotId = entity.id;
        translationEntity.languageId = languageId;
        translationEntity.config = cloneDeep(translations[languageId].config);
        translationEntity.customFields = cloneDeep(translations[languageId].customFields);

        entity.translations.add(translationEntity);
    });
}
