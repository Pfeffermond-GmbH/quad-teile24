<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\AiBundle\Mcp\Setting;

use LogicException;
use Mcp\Exception\ToolCallException;
use Pickware\DalBundle\Translation;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
readonly class McpSetting
{
    /**
     * @param string $key unique among all settings, for a system config setting its full system config key
     * @param list<McpSettingOption> $options the allowed values of a single-select or multi-select setting
     * @param ?string $entityName the referenced entity of an entity-reference(-list) setting
     */
    public function __construct(
        public string $key,
        public McpSettingArea $area,
        public Translation $label,
        public string $description,
        public McpSettingType $type,
        public McpSettingScope $scope = McpSettingScope::Global,
        public mixed $defaultValue = null,
        public array $options = [],
        public ?string $entityName = null,
        public ?float $minimum = null,
        public ?float $exclusiveMinimum = null,
        public ?float $maximum = null,
        public bool $nullable = false,
    ) {
        if (in_array($type, [McpSettingType::SingleSelect, McpSettingType::MultiSelect], true) && $options === []) {
            throw new LogicException(sprintf('The select setting \'%s\' declares no options.', $key));
        }
        if (in_array($type, [McpSettingType::EntityReference, McpSettingType::EntityReferenceList], true) && $entityName === null) {
            throw new LogicException(sprintf('The entity reference setting \'%s\' declares no entity.', $key));
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function describe(): array
    {
        return array_filter(
            [
                'key' => $this->key,
                'area' => $this->area->getPath()->toArray(),
                'label' => $this->label->toArray(),
                'description' => $this->description,
                'type' => $this->type->value,
                'scope' => $this->scope->value,
                'defaultValue' => $this->defaultValue,
                'options' => array_map(fn(McpSettingOption $option) => $option->describe(), $this->options),
                'entityName' => $this->entityName,
                'minimum' => $this->minimum,
                'exclusiveMinimum' => $this->exclusiveMinimum,
                'maximum' => $this->maximum,
                'nullable' => $this->nullable ?: null,
                'secret' => $this->type === McpSettingType::Secret ? 'The value is a secret and cannot be read or changed through tools. The merchant views and changes it in the administration.' : null,
            ],
            fn(mixed $value): bool => $value !== null && $value !== [],
        );
    }

    /**
     * The text as the setting lists show it: in English, followed by the German text when it differs.
     */
    public static function describeTranslation(Translation $text): string
    {
        return $text->getEnglish() === $text->getGerman() ? $text->getEnglish() : sprintf('%s (DE: %s)', $text->getEnglish(), $text->getGerman());
    }

    public function assertNotSecret(): void
    {
        if ($this->type === McpSettingType::Secret) {
            throw $this->secretValue();
        }
    }

    /**
     * Returns the value as the system config stores it, or rejects a value the setting does not accept.
     */
    public function normalizeValue(mixed $value): mixed
    {
        if ($value === null) {
            if (!$this->nullable) {
                throw $this->invalidValue('it must not be empty');
            }

            return null;
        }

        return match ($this->type) {
            McpSettingType::Boolean => is_bool($value) ? $value : throw $this->invalidValue('it must be true or false'),
            McpSettingType::Integer => $this->normalizeNumber(
                is_int($value) ? $value : throw $this->invalidValue('it must be a whole number'),
            ),
            McpSettingType::Number => $this->normalizeNumber(
                is_int($value) || is_float($value) ? $value : throw $this->invalidValue('it must be a number'),
            ),
            McpSettingType::Text => is_string($value) ? $value : throw $this->invalidValue('it must be a text'),
            McpSettingType::Time => $this->normalizeTime($value),
            McpSettingType::SingleSelect => $this->normalizeOption($value),
            McpSettingType::MultiSelect => $this->assertMinimumCount(array_values(array_unique(array_map(
                $this->normalizeOption(...),
                is_array($value) && array_is_list($value) ? $value : throw $this->invalidValue('it must be a list of options'),
            )))),
            McpSettingType::EntityReference => $this->normalizeId($value),
            McpSettingType::EntityReferenceList => array_values(array_unique(array_map(
                $this->normalizeId(...),
                is_array($value) && array_is_list($value) ? $value : throw $this->invalidValue('it must be a list of IDs'),
            ))),
            McpSettingType::Json => is_array($value) ? $value : throw $this->invalidValue('it must be a list or an object as its description defines'),
            McpSettingType::Secret => throw $this->secretValue(),
        };
    }

    private function normalizeNumber(int|float $value): int|float
    {
        if ($this->minimum !== null && $value < $this->minimum) {
            throw $this->invalidValue(sprintf('it must be at least %s', $this->minimum));
        }
        if ($this->exclusiveMinimum !== null && $value <= $this->exclusiveMinimum) {
            throw $this->invalidValue(sprintf('it must be greater than %s', $this->exclusiveMinimum));
        }
        if ($this->maximum !== null && $value > $this->maximum) {
            throw $this->invalidValue(sprintf('it must be at most %s', $this->maximum));
        }

        return $value;
    }

    /**
     * The minimum of a multi-select setting is the number of options it must contain.
     *
     * @param list<string|int> $options
     * @return list<string|int>
     */
    private function assertMinimumCount(array $options): array
    {
        if ($this->minimum !== null && count($options) < $this->minimum) {
            throw $this->invalidValue(sprintf('it must contain at least %d of the options', $this->minimum));
        }

        return $options;
    }

    /**
     * Stores a time of day in UTC as the system config does for time fields, such as `06:30:00+00:00`.
     */
    private function normalizeTime(mixed $value): string
    {
        if (!is_string($value) || preg_match('/^([01]\\d|2[0-3]):([0-5]\\d)(?::([0-5]\\d))?(?:\\+00:00|Z)?$/', $value, $matches) !== 1) {
            throw $this->invalidValue('it must be a time of day in UTC as HH:MM, such as 06:30');
        }

        return sprintf('%s:%s:%s+00:00', $matches[1], $matches[2], $matches[3] ?? '00');
    }

    private function normalizeOption(mixed $value): string|int
    {
        $values = array_map(fn(McpSettingOption $option) => $option->value, $this->options);
        if (!(is_string($value) || is_int($value)) || !in_array($value, $values, true)) {
            throw $this->invalidValue(sprintf(
                'allowed options are %s',
                implode(', ', array_map(fn(McpSettingOption $option) => $option->describeInline(), $this->options)),
            ));
        }

        return $value;
    }

    private function normalizeId(mixed $value): string
    {
        if (!is_string($value) || !Uuid::isValid(mb_strtolower($value))) {
            throw $this->invalidValue(sprintf('it must reference a %s by its ID', $this->entityName));
        }

        return mb_strtolower($value);
    }

    private function secretValue(): ToolCallException
    {
        return new ToolCallException(sprintf(
            'The setting \'%s\' is a secret: its value cannot be read or changed through tools. The merchant views and changes it in the administration under %s.',
            $this->key,
            self::describeTranslation($this->area->getPath()),
        ));
    }

    private function invalidValue(string $reason): ToolCallException
    {
        return new ToolCallException(sprintf('The value for the setting \'%s\' is invalid: %s.', $this->key, $reason));
    }
}
