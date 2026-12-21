<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\ParcelHydration\Event;

use Shopware\Core\Framework\Context;
use Symfony\Contracts\EventDispatcher\Event;

class ResolveMissingMidCodesEvent extends Event
{
    /** @var array<string, string|null> */
    private array $midCodesByProductId;

    /**
     * @param list<string> $productIds
     */
    public function __construct(
        array $productIds,
        private readonly Context $context,
    ) {
        $this->midCodesByProductId = array_fill_keys($productIds, null);
    }

    /**
     * @return list<string>
     */
    public function getProductIds(): array
    {
        return array_keys($this->midCodesByProductId);
    }

    public function getContext(): Context
    {
        return $this->context;
    }

    public function setMidCode(string $productId, ?string $midCode): void
    {
        $this->midCodesByProductId[$productId] = $midCode;
    }

    public function getMidCode(string $productId): ?string
    {
        return $this->midCodesByProductId[$productId] ?? null;
    }
}
