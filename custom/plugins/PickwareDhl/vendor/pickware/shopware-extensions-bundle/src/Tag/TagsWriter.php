<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareExtensionsBundle\Tag;

use LogicException;
use Pickware\DalBundle\EntityManager;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ReferenceVersionField;
use Shopware\Core\System\Tag\TagCollection;
use Shopware\Core\System\Tag\TagDefinition;

final class TagsWriter
{
    public function __construct(private readonly EntityManager $entityManager) {}

    /**
     * @param class-string<EntityDefinition<Entity>> $definitionClass
     * @param list<string> $tagIds
     */
    public function add(string $definitionClass, string $id, array $tagIds, Context $context): void
    {
        $this->entityManager->runInTransactionWithRetry(function() use ($definitionClass, $id, $tagIds, $context): void {
            $tagIdsToAdd = array_values(array_diff(
                array_unique($tagIds),
                $this->lockAndGetAssignedTagIds($definitionClass, $id, $context),
            ));
            if ($tagIdsToAdd === []) {
                return;
            }

            $unknownTagIds = array_values(array_diff(
                $tagIdsToAdd,
                $this->entityManager->findBy(TagDefinition::class, ['id' => $tagIdsToAdd], $context)->getIds(),
            ));
            if ($unknownTagIds !== []) {
                throw TagException::tagsNotFound($unknownTagIds);
            }

            $this->entityManager->create(
                $this->getTagsAssociation($definitionClass)->getMappingDefinition()::class,
                $this->createMappingPrimaryKeys($definitionClass, $id, $tagIdsToAdd, $context),
                $context,
            );
        });
    }

    /**
     * @param class-string<EntityDefinition<Entity>> $definitionClass
     * @param list<string> $tagIds
     */
    public function remove(string $definitionClass, string $id, array $tagIds, Context $context): void
    {
        $this->entityManager->runInTransactionWithRetry(function() use ($definitionClass, $id, $tagIds, $context): void {
            $tagIdsToRemove = array_values(array_intersect(
                $this->lockAndGetAssignedTagIds($definitionClass, $id, $context),
                $tagIds,
            ));
            if ($tagIdsToRemove === []) {
                return;
            }

            $this->entityManager->delete(
                $this->getTagsAssociation($definitionClass)->getMappingDefinition()::class,
                $this->createMappingPrimaryKeys($definitionClass, $id, $tagIdsToRemove, $context),
                $context,
            );
        });
    }

    /**
     * @param class-string<EntityDefinition<Entity>> $definitionClass
     * @return list<string>
     */
    private function lockAndGetAssignedTagIds(string $definitionClass, string $id, Context $context): array
    {
        $this->entityManager->lockPessimistically($definitionClass, ['id' => $id], $context);
        $entity = $this->entityManager->findByPrimaryKey($definitionClass, $id, $context, ['tags']);
        if ($entity === null) {
            throw TagException::entityNotFound(
                $this->entityManager->getEntityDefinition($definitionClass)->getEntityName(),
                $id,
            );
        }

        /** @var TagCollection $tags */
        $tags = $entity->get('tags');

        return array_values($tags->getIds());
    }

    /**
     * @param class-string<EntityDefinition<Entity>> $definitionClass
     */
    private function getTagsAssociation(string $definitionClass): ManyToManyAssociationField
    {
        $field = $this->entityManager->getEntityDefinition($definitionClass)->getField('tags');
        if (!$field instanceof ManyToManyAssociationField) {
            throw new LogicException(sprintf('The entity definition \'%s\' has no many-to-many association "tags".', $definitionClass));
        }

        return $field;
    }

    /**
     * @param class-string<EntityDefinition<Entity>> $definitionClass
     * @param list<string> $tagIds
     * @return list<array<string, string>>
     */
    private function createMappingPrimaryKeys(string $definitionClass, string $id, array $tagIds, Context $context): array
    {
        $tagsAssociation = $this->getTagsAssociation($definitionClass);
        $mappingFields = $tagsAssociation->getMappingDefinition()->getFields();
        $localPropertyName = $mappingFields->getByStorageName($tagsAssociation->getMappingLocalColumn())?->getPropertyName();
        $referencePropertyName = $mappingFields->getByStorageName($tagsAssociation->getMappingReferenceColumn())?->getPropertyName();
        if ($localPropertyName === null || $referencePropertyName === null) {
            throw new LogicException(sprintf('The tags mapping of \'%s\' does not declare its mapping columns.', $definitionClass));
        }
        $versionPropertyNames = [];
        foreach ($tagsAssociation->getMappingDefinition()->getPrimaryKeys() as $primaryKeyField) {
            if ($primaryKeyField instanceof ReferenceVersionField) {
                $versionPropertyNames[] = $primaryKeyField->getPropertyName();
            }
        }

        // Concurrent writers that share a tag deadlock unless all of them write the mapping rows in the same order (#11707).
        sort($tagIds);

        return array_map(
            fn(string $tagId) => array_merge(
                [
                    $localPropertyName => $id,
                    $referencePropertyName => $tagId,
                ],
                array_fill_keys($versionPropertyNames, $context->getVersionId()),
            ),
            $tagIds,
        );
    }
}
