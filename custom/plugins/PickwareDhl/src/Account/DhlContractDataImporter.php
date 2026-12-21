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

use GuzzleHttp\Client;
use Pickware\PhpStandardLibrary\Json\Json;
use Pickware\PickwareDhl\Account\Request\UserRequest;
use Pickware\PickwareDhl\Api\DhlApiClientException;
use Pickware\PickwareDhl\Api\DhlAuthenticationException;
use Pickware\PickwareDhl\Api\DhlParcelApiClientFactory;
use Pickware\PickwareDhl\Api\DhlParcelDeSubSystem;
use Pickware\PickwareDhl\Config\DhlConfig;
use Pickware\PickwareDhl\Installation\DhlCarrierConfigurationDescription;
use Pickware\PickwareDhl\ReturnLabel\Request\GetAvailableReturnLocationsRequest;
use Pickware\PickwareDhl\ReturnLabel\Response\GetAvailableReturnLocationsResponse;
use Pickware\PickwareDhl\ReturnLabel\ReturnLocation;
use Pickware\ShippingBundle\Config\Config;
use Shopware\Core\Framework\Context;

class DhlContractDataImporter
{
    public function __construct(
        private readonly DhlParcelApiClientFactory $apiClientFactory,
    ) {}

    /**
     * @return array<string, string|null> the customer number and the billing number of every booked product, the
     *     billing numbers DHL does not know are emptied
     */
    public function importContractData(Config $carrierConfig, Context $context): array
    {
        $values = $this->getEmptyValuesOfFieldsStartingWith('billingNumber');
        try {
            $contractData = $this->fetchContractData($carrierConfig, $context);
        } catch (DhlAuthenticationException $exception) {
            throw DhlApiClientException::contractDataCredentialsRejected($exception);
        }

        if ($contractData->getCustomerNumber() !== '') {
            $values['customerNumber'] = $contractData->getCustomerNumber();
        }
        foreach ($contractData->getBookedProducts() as $bookedProduct) {
            $values['billingNumber' . $bookedProduct->getProduct()->getCode()] = $bookedProduct->getBillingNumbers()[0];
        }

        return $values;
    }

    /**
     * @return array<string, string|null> the return receiver of every country, the return receivers DHL does not know
     *     are emptied
     */
    public function importReturnReceivers(Config $carrierConfig, Context $context): array
    {
        $values = $this->getEmptyValuesOfFieldsStartingWith('returnReceiver');
        try {
            $returnReceivers = $this->fetchReturnReceivers($carrierConfig, $context);
        } catch (DhlAuthenticationException $exception) {
            throw DhlApiClientException::returnReceiversRejected($exception);
        }

        foreach ($returnReceivers as $iso2Code => $returnLocation) {
            $fieldName = 'returnReceiver' . ucfirst(mb_strtolower($iso2Code));
            // DHL also offers return receivers in countries the configuration has no field for.
            if (array_key_exists($fieldName, $values)) {
                $values[$fieldName] = $returnLocation->getId();
            }
        }

        return $values;
    }

    public function fetchContractData(Config $carrierConfig, Context $context): DhlContractData
    {
        $userResponse = $this->createApiClient(DhlParcelDeSubSystem::Account, $carrierConfig, $context)->send(new UserRequest());

        return DhlContractData::createFromMyAccountApi(Json::decodeToObject((string) $userResponse->getBody()));
    }

    /**
     * @return array<string, ReturnLocation> keyed by the ISO2 code of the country
     */
    public function fetchReturnReceivers(Config $carrierConfig, Context $context): array
    {
        return GetAvailableReturnLocationsResponse::fromResponseInterface(
            $this->createApiClient(DhlParcelDeSubSystem::Returns, $carrierConfig, $context)->send(new GetAvailableReturnLocationsRequest()),
        )->getFirstReturnReceiverForAllCounties();
    }

    /**
     * @return array<string, null>
     */
    private function getEmptyValuesOfFieldsStartingWith(string $fieldNamePrefix): array
    {
        $fieldNames = array_filter(
            (new DhlCarrierConfigurationDescription())->getFieldNames(),
            fn(string $fieldName) => str_starts_with($fieldName, $fieldNamePrefix),
        );

        return array_fill_keys($fieldNames, null);
    }

    private function createApiClient(DhlParcelDeSubSystem $subSystem, Config $carrierConfig, Context $context): Client
    {
        return $this->apiClientFactory->createParcelApiClient(
            (new DhlConfig($carrierConfig))->getDhlParcelApiClientConfig($subSystem),
            $subSystem,
            $context,
        );
    }
}
