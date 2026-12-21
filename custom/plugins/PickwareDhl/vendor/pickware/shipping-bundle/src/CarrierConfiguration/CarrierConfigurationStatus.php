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

use JsonSerializable;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class CarrierConfigurationStatus implements JsonSerializable
{
    public const DEFAULT_SCOPE = 'default';

    /**
     * @param list<string> $salesChannelIdsWithOwnValues
     * @param array<string, list<string>> $missingFieldNamesBySalesChannelId keyed by sales channel id or DEFAULT_SCOPE
     */
    public function __construct(
        private readonly string $carrierTechnicalName,
        private readonly CarrierConfigurationState $state,
        private readonly bool $isConfiguredForAllSalesChannels = false,
        private readonly array $salesChannelIdsWithOwnValues = [],
        private readonly array $missingFieldNamesBySalesChannelId = [],
    ) {}

    public function getCarrierTechnicalName(): string
    {
        return $this->carrierTechnicalName;
    }

    public function getState(): CarrierConfigurationState
    {
        return $this->state;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return [
            'carrierTechnicalName' => $this->carrierTechnicalName,
            'state' => $this->state,
            'isConfiguredForAllSalesChannels' => $this->isConfiguredForAllSalesChannels,
            'salesChannelIdsWithOwnValues' => $this->salesChannelIdsWithOwnValues,
            'missingFieldNamesBySalesChannelId' => (object) $this->missingFieldNamesBySalesChannelId,
        ];
    }
}
