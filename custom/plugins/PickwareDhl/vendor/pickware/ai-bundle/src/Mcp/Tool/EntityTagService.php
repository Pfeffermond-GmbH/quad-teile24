<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Tool;

use InvalidArgumentException;
use Pickware\DalBundle\EntityManager;
use Pickware\PhpStandardLibrary\Json\Json;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\DefinitionInstanceRegistry;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ReferenceVersionField;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\Tag\TagDefinition;

class EntityTagService
{
    public function __construct(
        private readonly EntityManager $entityManager,
        private readonly DefinitionInstanceRegistry $definitionRegistry,
        private readonly EntityIdentifierNormalizer $identifierNormalizer,
    ) {}

    /**
     * @param list<array<string, string>|string> $ids
     * @param list<string> $tags
     */
    public function addTags(string $entityName, array $ids, array $tags, Context $context): void
    {
        $definition = $this->definitionRegistry->getByEntityName($entityName);
        $association = $this->getTagsAssociation($definition);
        $tagNames = $this->normalizeTagNames($tags);
        $normalizedIds = $this->normalizeIdentifiers($definition, $ids);
        /** @var class-string<EntityDefinition<Entity>> $mappingDefinitionClassName */
        $mappingDefinitionClassName = get_class($association->getMappingDefinition());

        $this->entityManager->runInTransactionWithRetry(function() use (
            $context,
            $definition,
            $association,
            $normalizedIds,
            $tagNames,
            $mappingDefinitionClassName,
        ): void {
            if ($tagNames !== []) {
                // Tag names are not DB-unique, so lock before re-checking to serialize concurrent missing-tag creation.
                $this->entityManager->lockPessimistically(TagDefinition::class, ['name' => $tagNames], $context);
            }
            $tagIdsByName = $this->findTagIdsByName($tagNames, $context);
            foreach ($tagNames as $tagName) {
                $tagIdsByName[$tagName] ??= Uuid::randomHex();
            }

            $this->entityManager->upsert(
                TagDefinition::class,
                array_map(
                    fn(string $tagName): array => [
                        'id' => $tagIdsByName[$tagName],
                        'name' => $tagName,
                    ],
                    $tagNames,
                ),
                $context,
            );

            $this->entityManager->upsert(
                $mappingDefinitionClassName,
                $this->createMappingPayloads(
                    $definition,
                    $association,
                    $normalizedIds,
                    array_map(fn(string $tagName): string => $tagIdsByName[$tagName], $tagNames),
                ),
                $context,
            );
        });
    }

    /**
     * @param list<array<string, string>|string> $ids
     * @param list<string> $tags
     */
    public function removeTags(string $entityName, array $ids, array $tags, Context $context): void
    {
        $definition = $this->definitionRegistry->getByEntityName($entityName);
        $association = $this->getTagsAssociation($definition);
        $tagNames = $this->normalizeTagNames($tags);
        $normalizedIds = $this->normalizeIdentifiers($definition, $ids);

        $this->entityManager->runInTransactionWithRetry(function() use (
            $context,
            $definition,
            $association,
            $normalizedIds,
            $tagNames,
        ): void {
            $tagIdsByName = $this->findTagIdsByName($tagNames, $context);
            if ($tagIdsByName === []) {
                return;
            }

            /** @var class-string<EntityDefinition<Entity>> $mappingDefinitionClassName */
            $mappingDefinitionClassName = get_class($association->getMappingDefinition());
            $this->entityManager->delete(
                $mappingDefinitionClassName,
                $this->createMappingPayloads(
                    $definition,
                    $association,
                    $normalizedIds,
                    array_map(fn(string $tagName): string => $tagIdsByName[$tagName], array_keys($tagIdsByName)),
                ),
                $context,
            );
        });
    }

    /**
     * @param EntityDefinition<Entity> $definition
     */
    private function getTagsAssociation(EntityDefinition $definition): ManyToManyAssociationField
    {
        $field = $definition->getFields()->get('tags');
        if (
            !$field instanceof ManyToManyAssociationField
            || $field->getToManyReferenceDefinition()->getEntityName() !== TagDefinition::ENTITY_NAME
        ) {
            throw new TagException(sprintf(
                '%s does not support tags. Supported taggable entities: %s.',
                $definition->getEntityName(),
                implode(', ', $this->getTaggableEntityNames()),
            ));
        }

        return $field;
    }

    /**
     * @return list<string>
     */
    public function getTagMappingEntityNames(): array
    {
        $mappingEntityNames = [];
        foreach ($this->getTaggableDefinitions() as $definition) {
            /** @var ManyToManyAssociationField $field */
            $field = $definition->getFields()->get('tags');
            $mappingEntityNames[] = $field->getMappingDefinition()->getEntityName();
        }

        $mappingEntityNames = array_values(array_unique($mappingEntityNames));
        sort($mappingEntityNames);

        return $mappingEntityNames;
    }

    /**
     * Read from the taggable side rather than from the tag definition: an entity may declare its
     * `tags` association without the tag definition declaring the reverse, and the tools work on
     * whatever the caller passes.
     *
     * @return list<EntityDefinition<Entity>>
     */
    private function getTaggableDefinitions(): array
    {
        $definitions = [];
        foreach ($this->definitionRegistry->getDefinitions() as $definition) {
            $field = $definition->getFields()->get('tags');
            if (
                $field instanceof ManyToManyAssociationField
                && $field->getToManyReferenceDefinition()->getEntityName() === TagDefinition::ENTITY_NAME
            ) {
                $definitions[] = $definition;
            }
        }

        return $definitions;
    }

    /**
     * @return list<string>
     */
    private function getTaggableEntityNames(): array
    {
        $taggableEntityNames = [];
        foreach ($this->getTaggableDefinitions() as $definition) {
            $taggableEntityNames[] = $definition->getEntityName();
        }

        sort($taggableEntityNames);

        return $taggableEntityNames;
    }

    /**
     * @param list<string> $tags
     * @return list<string>
     */
    private function normalizeTagNames(array $tags): array
    {
        $tagNames = array_values(array_unique(array_map('trim', $tags)));
        if (in_array('', $tagNames, true)) {
            throw new TagException('Tag names must not be empty.');
        }

        return $tagNames;
    }

    /**
     * @param list<string> $tagNames
     * @return array<string, string>
     */
    private function findTagIdsByName(array $tagNames, Context $context): array
    {
        if ($tagNames === []) {
            return [];
        }

        $tags = $this->entityManager->findBy(TagDefinition::class, ['name' => $tagNames], $context);
        $tagIdsByName = [];
        foreach ($tags as $tag) {
            $tagIdsByName[$tag->get('name')] = $tag->getUniqueIdentifier();
        }

        return $tagIdsByName;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param array<string, string>|string $id
     * @return array<string, string>
     */
    private function normalizeIdentifier(EntityDefinition $definition, string|array $id): array
    {
        try {
            return $this->identifierNormalizer->normalizeToPrimaryKeyPayload($definition, $id, includeVersionFields: false);
        } catch (InvalidArgumentException $e) {
            throw new TagException($e->getMessage(), 0, $e);
        }
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<array<string, string>|string> $ids
     * @return list<array<string, string>>
     */
    private function normalizeIdentifiers(EntityDefinition $definition, array $ids): array
    {
        if ($ids === []) {
            throw new TagException('ids must not be empty.');
        }

        $uniqueIds = [];
        foreach ($ids as $id) {
            $normalizedId = $this->normalizeIdentifier($definition, $id);
            $deduplicationKeyPayload = $normalizedId;
            ksort($deduplicationKeyPayload);
            $deduplicationKey = Json::stringify($deduplicationKeyPayload);
            $uniqueIds[$deduplicationKey] ??= $normalizedId;
        }

        return array_values($uniqueIds);
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param array<string, string> $id
     * @return array<string, string>
     */
    private function createMappingPayload(
        EntityDefinition $definition,
        ManyToManyAssociationField $association,
        array $id,
        string $tagId,
    ): array {
        $mappingDefinition = $association->getMappingDefinition();
        $mappingPayload = [
            $mappingDefinition->getFields()->getByStorageName($association->getMappingLocalColumn())->getPropertyName() => $id[$this->getFieldPropertyName($definition, $association->getLocalField())],
            $mappingDefinition->getFields()->getByStorageName($association->getMappingReferenceColumn())->getPropertyName() => $tagId,
        ];

        $referenceVersionField = $mappingDefinition->getFields()->getByStorageName($this->getReferenceVersionStorageName($association->getMappingLocalColumn()));
        if ($referenceVersionField instanceof ReferenceVersionField) {
            $mappingPayload[$referenceVersionField->getPropertyName()] = $id['versionId'] ?? Defaults::LIVE_VERSION;
        }

        return $mappingPayload;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<array<string, string>> $ids
     * @param list<string> $tagIds
     * @return list<array<string, string>>
     */
    private function createMappingPayloads(
        EntityDefinition $definition,
        ManyToManyAssociationField $association,
        array $ids,
        array $tagIds,
    ): array {
        $payloads = [];
        foreach ($ids as $id) {
            foreach ($tagIds as $tagId) {
                $payloads[] = $this->createMappingPayload($definition, $association, $id, $tagId);
            }
        }

        return $payloads;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     */
    private function getFieldPropertyName(EntityDefinition $definition, string $fieldName): string
    {
        $field = $definition->getFields()->get($fieldName) ?? $definition->getFields()->getByStorageName($fieldName);

        return $field?->getPropertyName() ?? $fieldName;
    }

    private function getReferenceVersionStorageName(string $referenceStorageField): string
    {
        return mb_substr($referenceStorageField, 0, -3) . '_version_id';
    }
}
