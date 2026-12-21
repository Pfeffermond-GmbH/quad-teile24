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

#[Exclude]
class ConfigurationField implements JsonSerializable
{
    /**
     * @param list<ConfigurationFieldOption> $options
     */
    public function __construct(
        private readonly string $name,
        private readonly ConfigurationFieldType $type,
        private readonly TranslatedText $label,
        private readonly bool $required = false,
        private readonly mixed $defaultValue = null,
        private readonly ?TranslatedText $helpText = null,
        private readonly ?TranslatedText $placeholder = null,
        private readonly ?int $maxLength = null,
        private readonly array $options = [],
        // Shown to copy, but set only by an action of the carrier, like a generated secret.
        private readonly bool $readOnly = false,
        private readonly ConfigurationFieldPlacement $placement = ConfigurationFieldPlacement::Fields,
    ) {}

    /**
     * @param array<string, mixed> $array
     */
    public static function fromArray(array $array): self
    {
        return new self(
            name: $array['name'],
            // A carrier of a newer release may store a type that this release does not know yet.
            type: ConfigurationFieldType::tryFrom($array['type']) ?? ConfigurationFieldType::Text,
            label: TranslatedText::fromArray($array['label']),
            required: $array['required'],
            defaultValue: $array['defaultValue'],
            helpText: $array['helpText'] === null ? null : TranslatedText::fromArray($array['helpText']),
            placeholder: $array['placeholder'] === null ? null : TranslatedText::fromArray($array['placeholder']),
            maxLength: $array['maxLength'],
            options: array_values(array_map(ConfigurationFieldOption::fromArray(...), $array['options'])),
            // A description that an older release of the carrier stored does not know this key yet.
            readOnly: $array['readOnly'] ?? false,
            // A carrier of an older release stores no placement, one of a newer release may store an unknown one.
            placement: ConfigurationFieldPlacement::tryFrom($array['placement'] ?? '') ?? ConfigurationFieldPlacement::Fields,
        );
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getLabel(): TranslatedText
    {
        return $this->label;
    }

    public function isRequired(): bool
    {
        return $this->required;
    }

    public function getType(): ConfigurationFieldType
    {
        return $this->type;
    }

    public function getHelpText(): ?TranslatedText
    {
        return $this->helpText;
    }

    /**
     * @return list<ConfigurationFieldOption>
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    public function isReadOnly(): bool
    {
        return $this->readOnly;
    }

    public function holdsText(): bool
    {
        return in_array($this->type, [ConfigurationFieldType::Text, ConfigurationFieldType::Textarea, ConfigurationFieldType::Password], true);
    }

    public function getDefaultValue(): mixed
    {
        return $this->defaultValue;
    }

    // Null removes the field from a scope, so that a sales channel inherits it.
    public function acceptsValue(mixed $value): bool
    {
        $optionValues = array_map(fn(ConfigurationFieldOption $option) => $option->getValue(), $this->options);
        $isOption = fn(mixed $optionValue) => is_string($optionValue) && (count($optionValues) === 0 || in_array($optionValue, $optionValues, true));

        return $value === null || match ($this->type) {
            ConfigurationFieldType::Text,
            ConfigurationFieldType::Textarea,
            ConfigurationFieldType::Password,
            ConfigurationFieldType::Time => is_string($value) && ($this->maxLength === null || mb_strlen($value) <= $this->maxLength),
            ConfigurationFieldType::Boolean => is_bool($value),
            ConfigurationFieldType::SingleSelect => $isOption($value),
            ConfigurationFieldType::MultiSelect => is_array($value) && array_is_list($value) && count(array_filter($value, $isOption)) === count($value),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'name' => $this->name,
            'type' => $this->type,
            'label' => $this->label,
            'required' => $this->required,
            'defaultValue' => $this->defaultValue,
            'helpText' => $this->helpText,
            'placeholder' => $this->placeholder,
            'maxLength' => $this->maxLength,
            'options' => $this->options,
            'readOnly' => $this->readOnly,
            'placement' => $this->placement,
        ];
    }
}
