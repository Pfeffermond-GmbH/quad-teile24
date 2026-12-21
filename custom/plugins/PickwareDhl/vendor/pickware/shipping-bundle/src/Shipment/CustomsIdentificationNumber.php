<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment;

use JsonSerializable;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final class CustomsIdentificationNumber implements JsonSerializable
{
    public function __construct(
        public readonly CustomsIdentificationNumberType $type,
        public readonly string $issuerCountryIsoCode,
        public readonly string $number,
    ) {}

    /**
     * @param array{type: string, issuerCountryIsoCode: string, number: string} $array
     */
    public static function fromArray(array $array): self
    {
        $type = (string) $array['type'];

        return new self(
            type: CustomsIdentificationNumberType::tryFrom($type) ?? throw ShipmentException::invalidCustomsIdentificationNumberType($type),
            issuerCountryIsoCode: (string) $array['issuerCountryIsoCode'],
            number: (string) $array['number'],
        );
    }

    public static function fromLegacyCustomsReference(string $customsReference, string $issuerCountryIsoCode): self
    {
        return new self(
            type: CustomsIdentificationNumberType::Other,
            issuerCountryIsoCode: $issuerCountryIsoCode,
            number: $customsReference,
        );
    }

    /**
     * @return array{type: string, issuerCountryIsoCode: string, number: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'type' => $this->type->value,
            'issuerCountryIsoCode' => $this->issuerCountryIsoCode,
            'number' => $this->number,
        ];
    }

    public function getTrimmedNumber(): string
    {
        return trim($this->number);
    }
}
