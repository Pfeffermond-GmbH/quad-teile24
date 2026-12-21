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
class ConfigurationGroup implements JsonSerializable
{
    /**
     * @param list<ConfigurationField> $fields
     * @param list<ConfigurationAction> $actions
     */
    public function __construct(
        private readonly string $name,
        private readonly TranslatedText $label,
        private readonly array $fields,
        private readonly array $actions = [],
        private readonly ?TranslatedText $description = null,
        private readonly int $columns = 2,
        private readonly ConfigurationGroupCollapsing $collapsing = ConfigurationGroupCollapsing::NotCollapsible,
        // A group of many optional fields, like one per country, shows only the filled ones and offers the others to add.
        private readonly bool $showsOnlyFilledFields = false,
        // The Administration shows the group only while this feature flag is active.
        private readonly ?string $featureFlag = null,
    ) {}

    /**
     * @param array<string, mixed> $array
     */
    public static function fromArray(array $array): self
    {
        return new self(
            name: $array['name'],
            label: TranslatedText::fromArray($array['label']),
            fields: array_values(array_map(ConfigurationField::fromArray(...), $array['fields'])),
            actions: array_values(array_map(ConfigurationAction::fromArray(...), $array['actions'])),
            description: $array['description'] === null ? null : TranslatedText::fromArray($array['description']),
            columns: $array['columns'],
            // A carrier of an older release stores no collapsing, one of a newer release may store an unknown one.
            collapsing: ConfigurationGroupCollapsing::tryFrom($array['collapsing'] ?? '') ?? ConfigurationGroupCollapsing::NotCollapsible,
            showsOnlyFilledFields: $array['showsOnlyFilledFields'] ?? false,
            featureFlag: $array['featureFlag'] ?? null,
        );
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getFeatureFlag(): ?string
    {
        return $this->featureFlag;
    }

    public function getLabel(): TranslatedText
    {
        return $this->label;
    }

    /**
     * @return list<ConfigurationField>
     */
    public function getFields(): array
    {
        return $this->fields;
    }

    /**
     * @return list<string>
     */
    public function getRequiredFieldNames(): array
    {
        return array_values(array_map(
            fn(ConfigurationField $field) => $field->getName(),
            array_filter($this->fields, fn(ConfigurationField $field) => $field->isRequired()),
        ));
    }

    /**
     * @return list<ConfigurationAction>
     */
    public function getActions(): array
    {
        return $this->actions;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label,
            'description' => $this->description,
            'columns' => $this->columns,
            'collapsing' => $this->collapsing,
            'showsOnlyFilledFields' => $this->showsOnlyFilledFields,
            'featureFlag' => $this->featureFlag,
            'fields' => $this->fields,
            'actions' => $this->actions,
        ];
    }
}
