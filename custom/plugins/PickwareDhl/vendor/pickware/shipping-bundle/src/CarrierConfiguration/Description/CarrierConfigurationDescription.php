<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CarrierConfiguration\Description;

use JsonSerializable;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * Describes the form of a carrier's configuration on the central carrier configuration page. The carrier installer
 * stores it with the carrier, so that the shipping bundle renders and validates the configuration without the carrier's
 * system config XML.
 */
#[Exclude]
class CarrierConfigurationDescription implements JsonSerializable
{
    /**
     * @param list<ConfigurationGroup> $groups
     * @param list<string> $additionalValueNames values the carrier stores in its configuration without a field in the
     *     form, e.g. the input of FedEx's account registration
     */
    public function __construct(
        private readonly array $groups,
        private readonly array $additionalValueNames = [],
    ) {}

    /**
     * @param array{groups: list<array<string, mixed>>, additionalValueNames?: list<string>} $array
     */
    public static function fromArray(array $array): self
    {
        return new self(
            array_map(ConfigurationGroup::fromArray(...), $array['groups']),
            $array['additionalValueNames'] ?? [],
        );
    }

    /**
     * @return list<ConfigurationGroup>
     */
    public function getGroups(): array
    {
        return $this->groups;
    }

    /**
     * @return list<string>
     */
    public function getFieldNames(): array
    {
        return array_map(fn(ConfigurationField $field) => $field->getName(), $this->getFields());
    }

    public function findFieldLabel(string $fieldName): ?TranslatedText
    {
        foreach ($this->getFields() as $field) {
            if ($field->getName() === $fieldName) {
                return $field->getLabel();
            }
        }

        return null;
    }

    public function findGroupOfField(string $fieldName): ?ConfigurationGroup
    {
        foreach ($this->groups as $group) {
            foreach ($group->getFields() as $field) {
                if ($field->getName() === $fieldName) {
                    return $group;
                }
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function getValueNames(): array
    {
        return [
            ...$this->getFieldNames(),
            ...$this->additionalValueNames,
        ];
    }

    /**
     * @return list<string>
     */
    public function getRequiredFieldNames(): array
    {
        return array_merge(...array_map(fn(ConfigurationGroup $group) => $group->getRequiredFieldNames(), $this->groups));
    }

    /**
     * @param array<string, mixed> $values field name => value
     * @return list<string> the names of the described fields whose value does not fit the field
     */
    public function getFieldNamesWithInvalidValues(array $values): array
    {
        return array_values(array_map(
            fn(ConfigurationField $field) => $field->getName(),
            array_filter(
                $this->getFields(),
                fn(ConfigurationField $field) => array_key_exists($field->getName(), $values) && !$field->acceptsValue($values[$field->getName()]),
            ),
        ));
    }

    /**
     * @return array<string, mixed> the default value of every field that declares one, keyed by field name
     */
    public function getDefaultValues(): array
    {
        $defaultValues = [];
        foreach ($this->getFields() as $field) {
            if ($field->getDefaultValue() !== null) {
                $defaultValues[$field->getName()] = $field->getDefaultValue();
            }
        }

        return $defaultValues;
    }

    /**
     * Installers seed the default values on every installation and update, so these alone do not configure a carrier.
     *
     * @param array<string, mixed> $values field name => value
     */
    public function consistsOnlyOfDefaultValues(array $values): bool
    {
        $defaultValues = $this->getDefaultValues();
        foreach ($values as $fieldName => $value) {
            if (!array_key_exists($fieldName, $defaultValues) || $defaultValues[$fieldName] !== $value) {
                return false;
            }
        }

        return count($values) > 0;
    }

    /**
     * @return list<string>
     */
    public function getActionNames(): array
    {
        return array_merge(...array_map(
            fn(ConfigurationGroup $group) => array_map(fn(ConfigurationAction $action) => $action->getName(), $group->getActions()),
            $this->groups,
        ));
    }

    public function findGroupWithAction(string $actionName): ?ConfigurationGroup
    {
        foreach ($this->groups as $group) {
            foreach ($group->getActions() as $action) {
                if ($action->getName() === $actionName) {
                    return $group;
                }
            }
        }

        return null;
    }

    /**
     * A text field may hold a number that the number field of an older release of the carrier stored.
     *
     * @param array<string, mixed> $values
     * @return array<string, mixed>
     */
    public function normalizeValues(array $values): array
    {
        foreach ($this->getFields() as $field) {
            $value = $values[$field->getName()] ?? null;
            if ($field->holdsText() && (is_int($value) || is_float($value))) {
                $values[$field->getName()] = (string) $value;
            }
        }

        return $values;
    }

    /**
     * @return array{groups: list<ConfigurationGroup>, additionalValueNames: list<string>}
     */
    public function jsonSerialize(): array
    {
        return [
            'groups' => $this->groups,
            'additionalValueNames' => $this->additionalValueNames,
        ];
    }

    /**
     * @return list<ConfigurationField>
     */
    private function getFields(): array
    {
        return array_merge(...array_map(fn(ConfigurationGroup $group) => $group->getFields(), $this->groups));
    }
}
