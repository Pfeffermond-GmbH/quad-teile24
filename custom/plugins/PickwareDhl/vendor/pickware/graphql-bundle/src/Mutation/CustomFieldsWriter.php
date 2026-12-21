<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\GraphqlBundle\Mutation;

use Pickware\DalBundle\EntityManager;
use Pickware\GraphqlBundle\Error\EntityNotFoundException;
use Pickware\GraphqlBundle\Error\GraphQLValidationException;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\System\CustomField\Aggregate\CustomFieldSet\CustomFieldSetDefinition;
use Shopware\Core\System\CustomField\CustomFieldDefinition;
use Shopware\Core\System\CustomField\CustomFieldEntity;

/**
 * Shared write path for the `customFields` of any entity exposed through
 * GraphQL. A mutation controller only supplies the entity's definition
 * and the decoded JSON payload; the per-entity method stays a thin
 * wrapper that reloads and returns the concrete entity type its schema
 * field declares. The DAL entity name used for key validation is derived
 * from the definition so the caller cannot pass a mismatching pair.
 *
 * The payload is merged into the stored custom fields by the DAL: keys
 * absent from the payload keep their value, a key set to null is stored
 * as null. Keys that are not defined for the target entity (via a
 * {@see CustomFieldSetDefinition}
 * related to the entity) are rejected, as is a payload that is not a JSON
 * object. A non-existent id is rejected as `NOT_FOUND` rather than
 * surfacing the DAL's write exception as an internal error.
 */
final class CustomFieldsWriter
{
    public function __construct(private readonly EntityManager $entityManager) {}

    /**
     * @param class-string<EntityDefinition<Entity>> $definitionClass
     * @param array<array-key, mixed> $customFields
     */
    public function merge(
        string $definitionClass,
        string $id,
        array $customFields,
        Context $context,
    ): void {
        if (array_is_list($customFields) && $customFields !== []) {
            throw new GraphQLValidationException('The custom fields payload must be a JSON object.');
        }

        $entityName = $this->entityManager->getEntityDefinition($definitionClass)->getEntityName();

        if ($this->entityManager->findByPrimaryKey($definitionClass, $id, $context) === null) {
            throw new EntityNotFoundException(sprintf('No %s found for id "%s".', $entityName, $id));
        }

        $undefinedKeys = array_values(array_diff(
            array_keys($customFields),
            $this->getDefinedCustomFieldNames($entityName, $context),
        ));
        if ($undefinedKeys !== []) {
            throw new GraphQLValidationException(
                sprintf('The following custom fields are not defined for the target entity: %s.', implode(', ', $undefinedKeys)),
                ['undefinedCustomFields' => $undefinedKeys],
            );
        }

        $this->entityManager->update(
            $definitionClass,
            [
                [
                    'id' => $id,
                    'customFields' => $customFields,
                ],
            ],
            $context,
        );
    }

    /**
     * @return list<string>
     */
    private function getDefinedCustomFieldNames(string $entityName, Context $context): array
    {
        return array_values($this->entityManager->findBy(
            CustomFieldDefinition::class,
            [
                'customFieldSet.relations.entityName' => $entityName,
                'active' => true,
            ],
            $context,
        )->map(static function(Entity $customField): string {
            assert($customField instanceof CustomFieldEntity);

            return $customField->getName();
        }));
    }
}
