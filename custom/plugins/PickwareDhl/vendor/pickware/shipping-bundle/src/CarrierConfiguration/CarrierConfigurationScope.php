<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\CarrierConfiguration;

use Pickware\ShippingBundle\CarrierConfiguration\Description\CarrierConfigurationDescription;
use Pickware\ShippingBundle\CarrierConfiguration\Description\ConfigurationGroup;
use Pickware\ShippingBundle\Config\ConfigException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

/**
 * The values of a carrier's configuration in the default scope or in the scope of a sales channel, which inherits the
 * values of the default scope that it does not set itself.
 */
#[Exclude]
class CarrierConfigurationScope
{
    /**
     * @param array<string, mixed> $ownValues the values that the scope sets itself, keyed by field name
     * @param array<string, mixed>|null $inheritedValues the values of the default scope, null for the default scope itself
     */
    public function __construct(
        private readonly string $carrierTechnicalName,
        private readonly CarrierConfigurationDescription $configurationDescription,
        private readonly array $ownValues,
        private readonly ?array $inheritedValues,
    ) {}

    public static function isBlank(mixed $value): bool
    {
        return in_array($value, [null, '', []], true);
    }

    /**
     * @param array<string, mixed> $draft possibly unsaved values of the scope, a null value removes the field from the
     *     scope, so that a sales channel inherits it
     */
    public function withDraft(array $draft): self
    {
        return new self(
            $this->carrierTechnicalName,
            $this->configurationDescription,
            array_filter([...$this->ownValues, ...$draft], fn(mixed $value) => $value !== null),
            $this->inheritedValues,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function getOwnValues(): array
    {
        return $this->ownValues;
    }

    /**
     * @return array<string, mixed>|null null for the default scope
     */
    public function getInheritedValues(): ?array
    {
        return $this->inheritedValues;
    }

    /**
     * @return array<string, mixed>
     */
    public function getEffectiveValues(): array
    {
        return [
            ...($this->inheritedValues ?? []),
            ...$this->ownValues,
        ];
    }

    /**
     * @return list<string> the required fields without an effective value, of the given group or of all groups
     */
    public function getMissingFieldNames(?ConfigurationGroup $group = null): array
    {
        $effectiveValues = $this->getEffectiveValues();

        return array_values(array_filter(
            ($group ?? $this->configurationDescription)->getRequiredFieldNames(),
            fn(string $fieldName) => self::isBlank($effectiveValues[$fieldName] ?? null),
        ));
    }

    /**
     * Rejects values of unknown fields, values that do not fit their field and required fields the draft empties. A
     * sales channel may leave a required field empty to inherit it, like in Shopware's system config.
     *
     * @param array<string, mixed> $draft
     */
    public function validateDraft(array $draft): void
    {
        $unknownFieldNames = array_values(array_diff(
            array_map(strval(...), array_keys($draft)),
            $this->configurationDescription->getValueNames(),
        ));
        if (count($unknownFieldNames) > 0) {
            throw ConfigException::unknownConfigurationFields($this->carrierTechnicalName, $unknownFieldNames);
        }
        $fieldNamesWithInvalidValues = $this->configurationDescription->getFieldNamesWithInvalidValues($draft);
        if (count($fieldNamesWithInvalidValues) > 0) {
            throw ConfigException::invalidConfigurationValues($this->carrierTechnicalName, $fieldNamesWithInvalidValues);
        }
        $emptiedFieldNames = array_values(array_filter(
            $this->configurationDescription->getRequiredFieldNames(),
            fn(string $fieldName) => array_key_exists($fieldName, $draft)
                && self::isBlank($draft[$fieldName])
                && ($this->inheritedValues === null || $draft[$fieldName] !== null),
        ));
        if (count($emptiedFieldNames) > 0) {
            throw ConfigException::missingConfigurationValues($this->carrierTechnicalName, $emptiedFieldNames);
        }
    }
}
