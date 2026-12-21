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
class ConfigurationFieldOption implements JsonSerializable
{
    public function __construct(
        private readonly string $value,
        private readonly TranslatedText $label,
    ) {}

    public function getValue(): string
    {
        return $this->value;
    }

    public function getLabel(): TranslatedText
    {
        return $this->label;
    }

    /**
     * @param array{value: string, label: array{'de-DE': string, 'en-GB': string}} $array
     */
    public static function fromArray(array $array): self
    {
        return new self(value: $array['value'], label: TranslatedText::fromArray($array['label']));
    }

    /**
     * @return array{value: string, label: TranslatedText}
     */
    public function jsonSerialize(): array
    {
        return [
            'value' => $this->value,
            'label' => $this->label,
        ];
    }
}
