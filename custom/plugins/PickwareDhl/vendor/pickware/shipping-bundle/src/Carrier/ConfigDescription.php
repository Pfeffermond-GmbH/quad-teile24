<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Carrier;

use Pickware\ShippingBundle\CarrierConfiguration\Description\TranslatedText;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

#[Exclude]
class ConfigDescription
{
    /**
     * @var array{elements?: list<array<string, mixed>>}
     */
    private array $configDescription;

    public static function readFromYamlFile(string $filename): self
    {
        try {
            return new self(Yaml::parseFile($filename) ?: []);
        } catch (ParseException $e) {
            // throw runtime exception because an invalid yaml is ALWAYS a programming error here.
            throw new RuntimeException(sprintf(
                'Yaml file %s could not be parsed: %s',
                $filename,
                $e->getMessage(),
            ), 0, $e);
        }
    }

    public static function createEmpty(): self
    {
        return new self([]);
    }

    /**
     * @param array{elements?: list<array<string, mixed>>} $shipmentConfigDescription
     */
    public function __construct(array $shipmentConfigDescription)
    {
        $this->configDescription = $shipmentConfigDescription;
    }

    /**
     * @return array<int|string, mixed>
     */
    public function getDefaultValues(): array
    {
        return self::getDefaultValuesFromConfigDescription($this->configDescription['elements'] ?? []);
    }

    /**
     * @param list<array<string, mixed>> $configDescription
     * @return array<int|string, mixed>
     */
    private static function getDefaultValuesFromConfigDescription(array $configDescription): array
    {
        $defaultValues = [[]];

        foreach ($configDescription as $configElement) {
            if (isset($configElement['elements'])) {
                $defaultValues[] = self::getDefaultValuesFromConfigDescription($configElement['elements']);
            } else {
                $defaultValues[] = [
                    $configElement['name'] => $configElement['default'] ?? null,
                ];
            }
        }

        return array_merge(...$defaultValues);
    }

    public function findOptionLabel(string $fieldName, string $value): ?TranslatedText
    {
        return self::findOptionLabelInElements($this->configDescription['elements'] ?? [], $fieldName, $value);
    }

    /**
     * @param list<array<string, mixed>> $elements
     */
    private static function findOptionLabelInElements(array $elements, string $fieldName, string $value): ?TranslatedText
    {
        foreach ($elements as $element) {
            if (isset($element['elements'])) {
                $label = self::findOptionLabelInElements($element['elements'], $fieldName, $value);
                if ($label !== null) {
                    return $label;
                }

                continue;
            }
            if (($element['name'] ?? null) !== $fieldName) {
                continue;
            }
            foreach ($element['options'] ?? [] as $option) {
                if ((string) $option['value'] === $value && isset($option['label']['de-DE'], $option['label']['en-GB'])) {
                    return TranslatedText::fromArray($option['label']);
                }
            }
        }

        return null;
    }

    /**
     * @return array{elements?: list<array<string, mixed>>}
     */
    public function getOptions(): array
    {
        return $this->configDescription;
    }
}
