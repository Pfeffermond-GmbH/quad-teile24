<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareExtensionsBundle\EntitySnapshotGeneration;

use Pickware\DalBundle\EntityManager;
use Shopware\Core\Checkout\Customer\CustomerCollection;
use Shopware\Core\Checkout\Customer\CustomerDefinition;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Framework\Context;

/**
 * @phpstan-type BillingAddressSnapshot array{
 *     company: ?string,
 *     firstName: string,
 *     lastName: string,
 *     street: string,
 *     additionalAddressLine1: ?string,
 *     additionalAddressLine2: ?string,
 *     zipcode: ?string,
 *     city: string,
 *     countryName: ?string,
 *     countryIso: ?string,
 *     phoneNumber: ?string,
 * }
 * @phpstan-type CustomerSnapshot array{
 *     firstName: string,
 *     lastName: string,
 *     customerNumber: string,
 *     email: string,
 *     company: ?string,
 *     salutationDisplayName: ?string,
 *     languageId: string,
 *     vatIds: ?list<string>,
 *     billingAddress: ?BillingAddressSnapshot,
 * }
 * @implements EntitySnapshotGenerator<CustomerSnapshot>
 */
#[AsEntitySnapshotGenerator(entityClass: CustomerDefinition::class)]
class CustomerSnapshotGenerator implements EntitySnapshotGenerator
{
    public function __construct(
        private readonly EntityManager $entityManager,
    ) {}

    public function generateSnapshots(array $ids, Context $context): array
    {
        /** @var CustomerCollection $customers */
        $customers = $this->entityManager->findBy(
            CustomerDefinition::class,
            ['id' => $ids],
            $context,
            [
                'salutation',
                'defaultBillingAddress.country',
            ],
        );

        return $customers->map(function(CustomerEntity $customer) {
            $salutationDisplayName = $customer->getSalutation()?->getTranslation('displayName');
            $vatIds = $customer->getVatIds();

            return [
                'firstName' => $customer->getFirstName(),
                'lastName' => $customer->getLastName(),
                'customerNumber' => $customer->getCustomerNumber(),
                'email' => $customer->getEmail(),
                'company' => $customer->getCompany(),
                'salutationDisplayName' => is_string($salutationDisplayName) ? $salutationDisplayName : null,
                'languageId' => $customer->getLanguageId(),
                'vatIds' => $vatIds === null ? null : array_values($vatIds),
                'billingAddress' => self::generateBillingAddressSnapshot($customer),
            ];
        });
    }

    /**
     * @return ?BillingAddressSnapshot
     */
    private static function generateBillingAddressSnapshot(CustomerEntity $customer): ?array
    {
        $address = $customer->getDefaultBillingAddress();
        if (!$address) {
            return null;
        }

        return [
            'company' => $address->getCompany(),
            'firstName' => $address->getFirstName(),
            'lastName' => $address->getLastName(),
            'street' => $address->getStreet(),
            'additionalAddressLine1' => $address->getAdditionalAddressLine1(),
            'additionalAddressLine2' => $address->getAdditionalAddressLine2(),
            'zipcode' => $address->getZipcode(),
            'city' => $address->getCity(),
            'countryName' => $address->getCountry()?->getTranslation('name'),
            'countryIso' => $address->getCountry()?->getIso(),
            'phoneNumber' => $address->getPhoneNumber(),
        ];
    }
}
