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

class CustomerReferenceConfiguration implements JsonSerializable
{
    public function __construct(
        private readonly CustomerReferenceSource $source = CustomerReferenceSource::OrderNumber,
        private readonly ?string $orderCustomFieldName = null,
    ) {}

    /**
     * @param array<string, mixed> $array
     */
    public static function fromArray(array $array): self
    {
        $source = $array['source'] ?? null;
        $orderCustomFieldName = $array['orderCustomFieldName'] ?? null;

        return new self(
            source: (is_string($source) ? CustomerReferenceSource::tryFrom($source) : null) ?? CustomerReferenceSource::OrderNumber,
            orderCustomFieldName: is_string($orderCustomFieldName) ? $orderCustomFieldName : null,
        );
    }

    public function getSource(): CustomerReferenceSource
    {
        return $this->source;
    }

    public function getOrderCustomFieldName(): ?string
    {
        return $this->orderCustomFieldName;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'source' => $this->source->value,
            'orderCustomFieldName' => $this->orderCustomFieldName,
        ];
    }
}
