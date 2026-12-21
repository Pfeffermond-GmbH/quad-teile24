<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\Account;

use JsonSerializable;
use stdClass;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
class DhlContractData implements JsonSerializable
{
    private string $customerNumber;

    /**
     * @var DhlContractDataBookedProduct[]
     */
    private array $bookedProducts;

    /**
     * @param DhlContractDataBookedProduct[] $bookedProducts
     */
    public function __construct(string $customerNumber, array $bookedProducts)
    {
        $this->customerNumber = $customerNumber;
        $this->bookedProducts = $bookedProducts;
    }

    public static function createFromMyAccountApi(stdClass $response): self
    {
        $bookedProducts = DhlContractDataBookedProduct::createFromMyAccountApi($response);

        return new self(
            count($bookedProducts) > 0 ? mb_substr($bookedProducts[0]->getBillingNumbers()[0], 0, 10) : '',
            $bookedProducts,
        );
    }

    public function getCustomerNumber(): string
    {
        return $this->customerNumber;
    }

    /**
     * @return DhlContractDataBookedProduct[]
     */
    public function getBookedProducts(): array
    {
        return $this->bookedProducts;
    }

    /**
     * @return array{customerNumber: string, bookedProducts: DhlContractDataBookedProduct[]}
     */
    public function jsonSerialize(): array
    {
        return [
            'customerNumber' => $this->customerNumber,
            'bookedProducts' => $this->bookedProducts,
        ];
    }
}
