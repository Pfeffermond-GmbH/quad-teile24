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

use BackedEnum;
use Pickware\DalBundle\EntityManager;
use Pickware\DalBundle\Field\EnumField;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Dbal\EntityDefinitionQueryHelper;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition;
use Shopware\Core\Framework\DataAbstractionLayer\Field\AssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\EnumField as CoreEnumField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Field;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToManyAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\ManyToOneAssociationField;
use Shopware\Core\Framework\DataAbstractionLayer\Field\StateMachineStateField;
use Shopware\Core\System\StateMachine\Aggregation\StateMachineState\StateMachineStateDefinition;
use Shopware\Core\System\StateMachine\Aggregation\StateMachineState\StateMachineStateEntity;

class FilterValueVocabulary
{
    private const STATE_TECHNICAL_NAME_FIELD = 'technicalName';

    public function __construct(private readonly EntityManager $entityManager) {}

    /**
     * @param EntityDefinition<Entity> $definition
     * @return list<string>|null The values the field accepts, or null if its values are not a closed vocabulary.
     */
    public function findAllowedValues(EntityDefinition $definition, string $fieldPath, Context $context): ?array
    {
        $fields = EntityDefinitionQueryHelper::getFieldsOfAccessor($definition, $fieldPath);
        $allowedValues = $this->findDeclaredValues($definition, $fields, $context);

        // An empty vocabulary says the shop cannot enumerate the field, not that no value is valid.
        return $allowedValues === [] ? null : $allowedValues;
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<Field> $fields
     * @return list<string>|null
     */
    private function findDeclaredValues(EntityDefinition $definition, array $fields, Context $context): ?array
    {
        $field = end($fields);
        if ($field instanceof EnumField) {
            return array_values($field->getAllowedValues());
        }
        if ($field instanceof CoreEnumField) {
            return array_values(array_map(
                static fn(BackedEnum $case): string => (string) $case->value,
                $field->getEnum()::cases(),
            ));
        }

        $stateMachineName = $this->findStateMachineNameOfFilteredState($definition, $fields);

        return $stateMachineName === null ? null : $this->getStateTechnicalNames($stateMachineName, $context);
    }

    /**
     * @param EntityDefinition<Entity> $definition
     * @param list<Field> $fields
     */
    private function findStateMachineNameOfFilteredState(EntityDefinition $definition, array $fields): ?string
    {
        $field = end($fields);
        if (
            !$field instanceof Field
            || $field->getPropertyName() !== self::STATE_TECHNICAL_NAME_FIELD
            || count($fields) < 2
        ) {
            return null;
        }

        $stateAssociation = $fields[count($fields) - 2];
        if (
            !$stateAssociation instanceof ManyToOneAssociationField
            || !$stateAssociation->getReferenceDefinition() instanceof StateMachineStateDefinition
        ) {
            return null;
        }

        $referencingDefinition = $definition;
        if (count($fields) > 2) {
            $referencingAssociation = $fields[count($fields) - 3];
            if (!$referencingAssociation instanceof AssociationField) {
                return null;
            }
            $referencingDefinition = $referencingAssociation instanceof ManyToManyAssociationField ? $referencingAssociation->getToManyReferenceDefinition() : $referencingAssociation->getReferenceDefinition();
        }

        $referencingField = $referencingDefinition->getFields()->getByStorageName($stateAssociation->getStorageName());

        return $referencingField instanceof StateMachineStateField ? $referencingField->getStateMachineName() : null;
    }

    /**
     * @return list<string>
     */
    private function getStateTechnicalNames(string $stateMachineName, Context $context): array
    {
        /** @var EntityCollection<StateMachineStateEntity> $states */
        $states = $this->entityManager->findBy(
            StateMachineStateDefinition::class,
            ['stateMachine.technicalName' => $stateMachineName],
            $context,
        );

        return array_values(array_unique(
            $states->map(static fn(StateMachineStateEntity $state): string => $state->getTechnicalName()),
        ));
    }
}
