<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\OrderDocumentTransmission;

use JsonSerializable;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class OrderDocumentTransmissionConfiguration implements JsonSerializable
{
    /**
     * @param list<string> $documentTypeTechnicalNames
     */
    public function __construct(
        private readonly array $documentTypeTechnicalNames = [],
    ) {}

    /**
     * @param array<string, mixed> $array
     */
    public static function fromArray(array $array): self
    {
        $documentTypeTechnicalNames = $array['documentTypeTechnicalNames'] ?? [];

        return new self(
            documentTypeTechnicalNames: is_array($documentTypeTechnicalNames) ? array_values(array_filter(
                $documentTypeTechnicalNames,
                is_string(...),
            )) : [],
        );
    }

    /**
     * @return list<string>
     */
    public function getDocumentTypeTechnicalNames(): array
    {
        return $this->documentTypeTechnicalNames;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'documentTypeTechnicalNames' => $this->documentTypeTechnicalNames,
        ];
    }
}
