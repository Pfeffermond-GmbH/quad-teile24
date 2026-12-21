<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\AddressVerification;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\BadResponseException;
use Pickware\PhpStandardLibrary\Collection\ImmutableCollection;
use Pickware\PhpStandardLibrary\Json\Json;
use Pickware\PickwareDhl\Adapter\DhlShipmentFactory;
use Pickware\PickwareDhl\Api\DhlApiClientException;
use Pickware\PickwareDhl\Api\DhlLabelRequestOptions;
use Pickware\PickwareDhl\Api\DhlParcelApiClientFactory;
use Pickware\PickwareDhl\Api\DhlParcelDeSubSystem;
use Pickware\PickwareDhl\Api\Requests\CreateLabelsRequest;
use Pickware\PickwareDhl\Config\DhlConfig;
use Pickware\ShippingBundle\AddressCheck\Model\AddressCheckFinding;
use Pickware\ShippingBundle\Parcel\Parcel;
use Pickware\ShippingBundle\Shipment\ShipmentBlueprint;
use Pickware\UnitsOfMeasurement\PhysicalQuantity\Weight;
use Shopware\Core\Framework\Context;
use stdClass;

class DhlAddressVerifier
{
    public function __construct(
        private readonly DhlShipmentFactory $shipmentFactory,
        private readonly DhlParcelApiClientFactory $dhlParcelApiClientFactory,
        private readonly DhlAddressValidationMessageMapper $addressValidationMessageMapper,
    ) {}

    /**
     * Sends the shipment blueprint to DHL in validate mode, which creates no label. The validation never demands a
     * codeable address, so DHL reports doubtful addresses as warnings and only unusable ones as errors.
     *
     * @return ImmutableCollection<AddressCheckFinding>
     */
    public function verifyReceiverAddress(ShipmentBlueprint $shipmentBlueprint, DhlConfig $dhlConfig, Context $context): ImmutableCollection
    {
        $dhlShipments = $this->shipmentFactory->createShipmentsForShipmentBlueprint(
            $this->createValidationShipmentBlueprint($shipmentBlueprint),
            $dhlConfig,
            $context,
        );
        $apiClient = $this->dhlParcelApiClientFactory->createParcelApiClient(
            $dhlConfig->getDhlParcelApiClientConfig(DhlParcelDeSubSystem::Parcels),
            DhlParcelDeSubSystem::Parcels,
            $context,
        );
        $request = (new CreateLabelsRequest(
            shipments: $dhlShipments,
            options: new DhlLabelRequestOptions(
                mustEncode: false,
                printFormat: null,
                validate: true,
            ),
        ))->withHeader('Accept-Language', 'de-DE');

        return $this->addressValidationMessageMapper->mapValidationResponseToFindings(
            $this->sendValidationRequest($apiClient, $request),
        );
    }

    /**
     * Only the receiver address is of interest, so one parcel without items suffices, with a weight DHL accepts.
     */
    private function createValidationShipmentBlueprint(ShipmentBlueprint $shipmentBlueprint): ShipmentBlueprint
    {
        $firstParcel = array_values($shipmentBlueprint->getParcels())[0] ?? null;
        $parcel = $firstParcel?->createCopyWithoutItems() ?? new Parcel();
        $parcel->setWeightOverwrite($firstParcel?->getTotalWeight() ?? new Weight(1, 'kg'));
        $validationShipmentBlueprint = clone $shipmentBlueprint;
        $validationShipmentBlueprint->setParcels([$parcel]);

        return $validationShipmentBlueprint;
    }

    private function sendValidationRequest(Client $apiClient, CreateLabelsRequest $request): stdClass
    {
        try {
            /** @var stdClass $responseBody */
            $responseBody = Json::decodeToObject((string) $apiClient->send($request)->getBody());

            return $responseBody;
        } catch (DhlApiClientException $exception) {
            $previous = $exception->getPrevious();
            // DHL answers a validation with findings, warnings included, with 400 and the messages in the body.
            if (!$previous instanceof BadResponseException || $previous->getResponse()->getStatusCode() !== 400) {
                throw $exception;
            }
            /** @var stdClass $responseBody */
            $responseBody = Json::decodeToObject((string) $previous->getResponse()->getBody());
            if (!isset($responseBody->items)) {
                throw $exception;
            }

            return $responseBody;
        }
    }
}
