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
 * A button in a group of the configuration form. The carrier executes it with the form's unsaved values (see
 * `CarrierConfigurationActionsCapability`), except for the credentials check every carrier shares.
 */
#[Exclude]
class ConfigurationAction implements JsonSerializable
{
    public const CHECK_CREDENTIALS = 'checkCredentials';

    public function __construct(
        private readonly string $name,
        private readonly TranslatedText $label,
    ) {}

    public static function checkCredentials(): self
    {
        return new self(self::CHECK_CREDENTIALS, new TranslatedText(german: 'Zugangsdaten überprüfen', english: 'Test credentials'));
    }

    /**
     * @param array{name: string, label: array{'de-DE': string, 'en-GB': string}} $array
     */
    public static function fromArray(array $array): self
    {
        return new self(name: $array['name'], label: TranslatedText::fromArray($array['label']));
    }

    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @return array{name: string, label: TranslatedText}
     */
    public function jsonSerialize(): array
    {
        return [
            'name' => $this->name,
            'label' => $this->label,
        ];
    }
}
