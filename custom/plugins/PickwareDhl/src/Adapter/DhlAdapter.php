<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\PickwareDhl\Adapter;

use DateInterval;
use DatePeriod;
use DateTimeImmutable;
use DateTimeZone;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\BadResponseException;
use JsonException;
use Pickware\DalBundle\EntityCollectionExtension;
use Pickware\DalBundle\EntityManager;
use Pickware\DocumentBundle\Document\PageFormat;
use Pickware\MoneyBundle\MoneyValue;
use Pickware\PhpStandardLibrary\Collection\ImmutableCollection;
use Pickware\PhpStandardLibrary\Json\Json;
use Pickware\PickwareDhl\Account\DhlContractDataImporter;
use Pickware\PickwareDhl\AddressVerification\DhlAddressValidationMessageMapper;
use Pickware\PickwareDhl\AddressVerification\DhlAddressVerifier;
use Pickware\PickwareDhl\Api\DhlApiClientException;
use Pickware\PickwareDhl\Api\DhlCredentialsValidator;
use Pickware\PickwareDhl\Api\DhlLabelRequestOptions;
use Pickware\PickwareDhl\Api\DhlParcelApiClientFactory;
use Pickware\PickwareDhl\Api\DhlParcelDeSubSystem;
use Pickware\PickwareDhl\Api\Requests\CloseOutShipmentsRequest;
use Pickware\PickwareDhl\Api\Requests\CreateLabelsRequest;
use Pickware\PickwareDhl\Api\Requests\DeleteLabelsRequest;
use Pickware\PickwareDhl\Api\Requests\GetManifestRequest;
use Pickware\PickwareDhl\Api\Shipment;
use Pickware\PickwareDhl\Config\DhlConfig;
use Pickware\PickwareDhl\FeatureFlag\DhlFeatureFlag;
use Pickware\PickwareDhl\Installation\DhlCarrier;
use Pickware\PickwareDhl\Installation\DhlCarrierConfigurationDescription;
use Pickware\PickwareDhl\ReturnLabel\Request\CreateReturnLabelRequest;
use Pickware\ShippingBundle\Carrier\AbstractCarrierAdapter;
use Pickware\ShippingBundle\Carrier\Capabilities\AddressVerificationCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\CancellationCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\CarrierConfigurationActionsCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\CashOnDeliveryCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\CredentialsValidationCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\CredentialsValidationResult;
use Pickware\ShippingBundle\Carrier\Capabilities\EndOfDayReportCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\MultiTrackingCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\OrderDocumentTransmissionCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\ReturnShipmentsRegistrationCapability;
use Pickware\ShippingBundle\Carrier\Capabilities\SupportsOrderLessShipments;
use Pickware\ShippingBundle\Carrier\CarrierAdapterRegistry;
use Pickware\ShippingBundle\Carrier\PageFormatProviding;
use Pickware\ShippingBundle\CarrierConfiguration\Description\TranslatedText;
use Pickware\ShippingBundle\Config\Config;
use Pickware\ShippingBundle\Config\ConfigException;
use Pickware\ShippingBundle\Config\ConfigService;
use Pickware\ShippingBundle\EndOfDayReport\EndOfDayReportException;
use Pickware\ShippingBundle\EndOfDayReport\EndOfDayReportPdf;
use Pickware\ShippingBundle\EndOfDayReport\EndOfDayReportResult;
use Pickware\ShippingBundle\OrderDocumentTransmission\OrderDocumentTransmissionException;
use Pickware\ShippingBundle\Shipment\Country;
use Pickware\ShippingBundle\Shipment\Model\ShipmentCollection;
use Pickware\ShippingBundle\Shipment\Model\ShipmentDefinition;
use Pickware\ShippingBundle\Shipment\Model\ShipmentEntity;
use Pickware\ShippingBundle\Shipment\Model\TrackingCodeDefinition;
use Pickware\ShippingBundle\Shipment\Model\TrackingCodeEntity;
use Pickware\ShippingBundle\Shipment\ShipmentBlueprint;
use Pickware\ShippingBundle\Shipment\ShipmentException;
use Pickware\ShippingBundle\Shipment\ShipmentsOperationDescription;
use Pickware\ShippingBundle\Shipment\ShipmentsOperationFailureReason;
use Pickware\ShippingBundle\Shipment\ShipmentsOperationResult;
use Pickware\ShippingBundle\Shipment\ShipmentsOperationResultSet;
use Psr\Clock\ClockInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\System\Country\CountryDefinition;
use Shopware\Core\System\Country\CountryEntity;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(
    name: CarrierAdapterRegistry::CONTAINER_TAG,
    attributes: [
        'technicalName' => DhlCarrier::TECHNICAL_NAME,
        'featureFlagNames' => [DhlFeatureFlag::NAME],
    ],
)]
class DhlAdapter extends AbstractCarrierAdapter implements AddressVerificationCapability, CarrierConfigurationActionsCapability, CredentialsValidationCapability, MultiTrackingCapability, CancellationCapability, ReturnShipmentsRegistrationCapability, CashOnDeliveryCapability, PageFormatProviding, SupportsOrderLessShipments, EndOfDayReportCapability, OrderDocumentTransmissionCapability
{
    public const TRACKING_CODE_TYPE_SHIPMENT_NUMBER = 'shipmentNumber';
    public const TRACKING_CODE_TYPE_RETURN_SHIPMENT_NUMBER = 'returnShipmentNumber';
    public const ERROR_SOURCE_LABEL = 'DHL';
    private const MAX_SHIPMENTS_PER_REQUEST = 30;

    public function __construct(
        private readonly DhlShipmentFactory $shipmentFactory,
        private readonly EntityManager $entityManager,
        private readonly DhlResponseProcessor $dhlResponseProcessor,
        private readonly DhlParcelApiClientFactory $dhlParcelApiClientFactory,
        private readonly DhlCredentialsValidator $credentialsValidator,
        private readonly DhlContractDataImporter $contractDataImporter,
        private readonly ConfigService $configService,
        private readonly ClockInterface $clock,
        private readonly DhlOrderDocumentAttacher $orderDocumentAttacher,
        private readonly DhlAddressVerifier $addressVerifier,
        private readonly DhlAddressValidationMessageMapper $addressValidationMessageMapper,
    ) {}

    public function getTransmittableOrderDocumentTypeTechnicalNames(): array
    {
        return DhlOrderDocumentAttacher::TRANSMITTABLE_ORDER_DOCUMENT_TYPE_TECHNICAL_NAMES;
    }

    /**
     * DHL's Parcel DE Shipping API limits refNo to 35 characters (and pads short ones to its minimum of 8).
     */
    public function getMaxCustomerReferenceLength(): ?int
    {
        return 35;
    }

    /**
     * @param string[] $shipmentNumbers
     */
    public static function getTrackingUrlForShipmentNumbers(array $shipmentNumbers): string
    {
        return sprintf(
            'https://www.dhl.de/de/privatkunden/dhl-sendungsverfolgung.html?piececode=%s',
            implode(',', $shipmentNumbers),
        );
    }

    public function registerShipments(
        array $shipmentIds,
        Config $carrierConfig,
        Context $context,
    ): ShipmentsOperationResultSet {
        // Since DHL has "shipments" and the shipping bundle has "shipments", in the following code, the naming
        // PickwareShipment and DhlShipment is used to distinguish between the two.

        $dhlConfig = new DhlConfig($carrierConfig);

        $pickwareShipmentsOperationResultSet = new ShipmentsOperationResultSet();
        /** @var ShipmentCollection $pickwareShipments */
        $pickwareShipments = $this->entityManager->findBy(
            ShipmentDefinition::class,
            ['id' => $shipmentIds],
            $context,
        );

        $dhlParcelDeApiClient = $this->dhlParcelApiClientFactory->createParcelApiClient(
            $dhlConfig->getDhlParcelApiClientConfig(DhlParcelDeSubSystem::Parcels),
            DhlParcelDeSubSystem::Parcels,
            $context,
        );
        $labelRequestGroups = [];
        foreach ($pickwareShipments as $pickwareShipment) {
            $operationDescription = ShipmentsOperationDescription::createLabels($pickwareShipment->getShipmentBlueprint(), $pickwareShipment->getIsReturnShipment(), null);

            try {
                $dhlShipments = $this->shipmentFactory->createShipmentsForShipment(
                    shipmentId: $pickwareShipment->getId(),
                    dhlConfig: $dhlConfig,
                    context: $context,
                );
                $dhlShipmentConfig = new DhlShipmentConfig($pickwareShipment->getShipmentBlueprint()->getShipmentConfig());
                $this->orderDocumentAttacher->attachOrderDocuments(
                    $dhlShipments,
                    $dhlShipmentConfig,
                    $pickwareShipment->getId(),
                    $dhlParcelDeApiClient,
                    $context,
                );
                $labelRequestOptions = $dhlShipmentConfig->getLabelRequestOptions($dhlConfig->getLabelPrintFormat());
                $labelRequestGroupKey = http_build_query($labelRequestOptions->toQueryParameters());
                $labelRequestGroups[$labelRequestGroupKey] ??= [
                    'options' => $labelRequestOptions,
                    'pickwareShipmentToDhlShipmentsMapping' => [],
                ];
                $labelRequestGroups[$labelRequestGroupKey]['pickwareShipmentToDhlShipmentsMapping'][$pickwareShipment->getId()] = $dhlShipments;
            } catch (ConfigException | DhlAdapterException | DhlApiClientException | OrderDocumentTransmissionException $e) {
                $pickwareShipmentsOperationResultSet->addShipmentOperationResult(
                    ShipmentsOperationResult::createFailedOperationResult(
                        [$pickwareShipment->getId()],
                        $operationDescription,
                        [$e->serializeToJsonApiError()],
                    ),
                );

                continue;
            }
        }

        foreach ($labelRequestGroups as $labelRequestGroup) {
            foreach ($this->chunkByDhlShipmentCount($labelRequestGroup['pickwareShipmentToDhlShipmentsMapping']) as $pickwareShipmentToDhlShipmentsMapping) {
                array_map(
                    $pickwareShipmentsOperationResultSet->addShipmentOperationResult(...),
                    $this->dhlResponseProcessor->processCreateLabelsResponse(
                        $this->createLabels(
                            dhlParcelDeApiClient: $dhlParcelDeApiClient,
                            pickwareShipmentToDhlShipmentsMapping: $pickwareShipmentToDhlShipmentsMapping,
                            labelRequestOptions: $labelRequestGroup['options'],
                            shipmentsOperationResultSet: $pickwareShipmentsOperationResultSet,
                        ),
                        labelSize: DhlLabelSize::fromPrintFormat($labelRequestGroup['options']->getPrintFormat()),
                        context: $context,
                    ),
                );
            }
        }

        return $pickwareShipmentsOperationResultSet;
    }

    /**
     * @param array<string, list<Shipment>> $pickwareShipmentToDhlShipmentsMapping
     * @return list<PickwareShipmentDhlShipmentCreationItemMapping>
     */
    private function createLabels(
        Client $dhlParcelDeApiClient,
        array $pickwareShipmentToDhlShipmentsMapping,
        DhlLabelRequestOptions $labelRequestOptions,
        ShipmentsOperationResultSet $shipmentsOperationResultSet,
    ): array {
        try {
            $response = $dhlParcelDeApiClient->send(
                new CreateLabelsRequest(
                    shipments: array_values(array_merge(...array_values($pickwareShipmentToDhlShipmentsMapping))),
                    options: $labelRequestOptions,
                ),
            );
            $responseRootObject = Json::decodeToObject((string) $response->getBody());
            $items = $responseRootObject->items;

            $shipmentIdResponseItemMapping = [];
            foreach ($pickwareShipmentToDhlShipmentsMapping as $pickwareShipmentId => $dhlShipments) {
                foreach ($dhlShipments as $dhlShipment) {
                    $shipmentIdResponseItemMapping[] = new PickwareShipmentDhlShipmentCreationItemMapping(
                        pickwareShipmentId: $pickwareShipmentId,
                        dhlShipmentCreationItem: array_shift($items),
                    );
                }
            }

            return $shipmentIdResponseItemMapping;
        } catch (DhlApiClientException $e) {
            $shipmentsOperationResultSet->addShipmentOperationResult(
                ShipmentsOperationResult::createFailedOperationResultFromSource(
                    array_keys($pickwareShipmentToDhlShipmentsMapping),
                    $labelRequestOptions->isMustEncode() ? 'Create encodable labels' : 'Create non-encodable labels',
                    self::ERROR_SOURCE_LABEL,
                    DhlCarrier::TECHNICAL_NAME,
                    [$e->serializeToJsonApiError()],
                    failureReasons: $this->hasReceiverAddressError($e) ? [ShipmentsOperationFailureReason::ReceiverAddressRejected] : [],
                ),
            );

            return [];
        }
    }

    public function generateTrackingUrlForTrackingCodes(array $trackingCodeIds, Context $context): string
    {
        $trackingCodes = $this->entityManager->findBy(
            TrackingCodeDefinition::class,
            ['id' => $trackingCodeIds],
            $context,
        );
        $shipmentNumbers = EntityCollectionExtension::getField($trackingCodes, 'trackingCode');

        return self::getTrackingUrlForShipmentNumbers($shipmentNumbers);
    }

    public function cancelShipments(
        array $shipmentIds,
        Config $carrierConfig,
        Context $context,
    ): ShipmentsOperationResultSet {
        /** @var ShipmentCollection $shipments */
        $shipments = $this->entityManager->findBy(
            ShipmentDefinition::class,
            ['id' => $shipmentIds],
            $context,
            ['trackingCodes'],
        );

        $shipmentsOperationResultSet = new ShipmentsOperationResultSet();

        $shipmentNumbers = [];
        $shipmentNumbersShipmentsMapping = [];
        foreach ($shipments as $shipment) {
            $numberOfCancellableTrackingCodesForShipment = 0;
            foreach ($shipment->getTrackingCodes() as $trackingCode) {
                $metaInformation = $trackingCode->getMetaInformation();
                if ($metaInformation['type'] !== self::TRACKING_CODE_TYPE_SHIPMENT_NUMBER) {
                    continue;
                }
                if (isset($metaInformation['cancelled']) && $metaInformation['cancelled']) {
                    $operationDescription = ShipmentsOperationDescription::cancelLabels($shipment->getShipmentBlueprint(), $shipment->getIsReturnShipment(), $trackingCode->getTrackingCode());
                    $shipmentsOperationResult = ShipmentsOperationResult::createSuccessfulOperationResult(
                        EntityCollectionExtension::getField($shipments, 'id'),
                        $operationDescription,
                    );
                    $shipmentsOperationResultSet->addShipmentOperationResult($shipmentsOperationResult);

                    continue;
                }
                $shipmentNumbers[] = $trackingCode->getTrackingCode();
                $shipmentNumbersShipmentsMapping[$trackingCode->getTrackingCode()][] = $shipment->getId();
                $numberOfCancellableTrackingCodesForShipment++;
            }

            if ($numberOfCancellableTrackingCodesForShipment === 0) {
                $operationDescription = ShipmentsOperationDescription::cancelLabels($shipment->getShipmentBlueprint(), $shipment->getIsReturnShipment(), null);
                $shipmentsOperationResult = ShipmentsOperationResult::createFailedOperationResult(
                    EntityCollectionExtension::getField($shipments, 'id'),
                    $operationDescription,
                    [DhlAdapterException::shipmentHasNoCancellableLabel()->serializeToJsonApiError()],
                );
                $shipmentsOperationResultSet->addShipmentOperationResult($shipmentsOperationResult);
            }
        }

        if (count($shipmentNumbers) === 0) {
            return $shipmentsOperationResultSet;
        }

        $dhlConfig = new DhlConfig($carrierConfig);
        $dhlApiClient = $this->dhlParcelApiClientFactory->createParcelApiClient(
            $dhlConfig->getDhlParcelApiClientConfig(DhlParcelDeSubSystem::Parcels),
            DhlParcelDeSubSystem::Parcels,
            $context,
        );

        try {
            $response = $dhlApiClient->send(new DeleteLabelsRequest($shipmentNumbers));
        } catch (DhlApiClientException $dhlClientException) {
            $shipmentsOperationResultSet->addShipmentOperationResult(
                ShipmentsOperationResult::createFailedOperationResultFromSource(
                    EntityCollectionExtension::getField($shipments, 'id'),
                    ShipmentsOperationDescription::cancelLabelsOfShipments(),
                    self::ERROR_SOURCE_LABEL,
                    DhlCarrier::TECHNICAL_NAME,
                    [$dhlClientException->serializeToJsonApiError()],
                ),
            );

            return $shipmentsOperationResultSet;
        }

        $responseJson = Json::decodeToObject((string) $response->getBody());

        $deletionItems = $responseJson->items;

        $trackingCodePayload = [];
        foreach ($deletionItems as $deletionItem) {
            $shipmentNumber = $deletionItem->shipmentNo;
            $affectedShipmentIds = $shipmentNumbersShipmentsMapping[$shipmentNumber];
            $affectedShipments = $shipments->filter(fn(ShipmentEntity $shipment) => in_array($shipment->getId(), $affectedShipmentIds, true));
            $affectedShipment = $affectedShipments->first();
            $operationDescription = ShipmentsOperationDescription::cancelLabels(
                $affectedShipment->getShipmentBlueprint(),
                $affectedShipment->getIsReturnShipment(),
                $shipmentNumber,
            );

            if ($deletionItem->sstatus->status === 200) {
                $shipmentsOperationResult = ShipmentsOperationResult::createSuccessfulOperationResult(
                    EntityCollectionExtension::getField($affectedShipments, 'id'),
                    $operationDescription,
                );

                // Mark the tracking codes as cancelled
                foreach ($affectedShipments as $affectedShipment) {
                    $affectedTrackingCodes = $affectedShipment->getTrackingCodes()->filter(fn(TrackingCodeEntity $trackingCode) => $trackingCode->getTrackingCode() === $shipmentNumber);

                    foreach ($affectedTrackingCodes as $affectedTrackingCode) {
                        $metaInformation = $affectedTrackingCode->getMetaInformation();
                        $metaInformation['cancelled'] = true;
                        $trackingCodePayload[] = [
                            'id' => $affectedTrackingCode->getId(),
                            'metaInformation' => $metaInformation,
                        ];
                    }
                }
            } else {
                $shipmentsOperationResult = ShipmentsOperationResult::createFailedOperationResultFromSource(
                    EntityCollectionExtension::getField($affectedShipments, 'id'),
                    $operationDescription,
                    self::ERROR_SOURCE_LABEL,
                    DhlCarrier::TECHNICAL_NAME,
                    [DhlAdapterException::labelCancellationRejected($deletionItem->sstatus->detail)->serializeToJsonApiError()],
                );
            }

            $shipmentsOperationResultSet->addShipmentOperationResult($shipmentsOperationResult);
        }

        if (count($trackingCodePayload) !== 0) {
            $this->entityManager->upsert(TrackingCodeDefinition::class, $trackingCodePayload, $context);
        }

        return $shipmentsOperationResultSet;
    }

    public function registerReturnShipments(
        array $shipmentIds,
        Config $carrierConfig,
        Context $context,
    ): ShipmentsOperationResultSet {
        /** @var ShipmentCollection $shipments */
        $shipments = $this->entityManager->findBy(ShipmentDefinition::class, ['id' => $shipmentIds], $context);
        $dhlConfig = new DhlConfig($carrierConfig);

        $parcelDeReturnApiClient = $this->dhlParcelApiClientFactory->createParcelApiClient(
            $dhlConfig->getDhlParcelApiClientConfig(DhlParcelDeSubSystem::Returns),
            DhlParcelDeSubSystem::Returns,
            $context,
        );

        $shipmentsOperationResultSet = new ShipmentsOperationResultSet();

        /** @var ShipmentEntity $shipment */
        foreach ($shipments as $shipment) {
            $operationDescription = ShipmentsOperationDescription::createLabels($shipment->getShipmentBlueprint(), $shipment->getIsReturnShipment(), null);
            if (!$shipment->getShipmentBlueprint()->getSenderAddress() || !$shipment->getShipmentBlueprint()->getSenderAddress()->getCountryIso()) {
                $operationResult = ShipmentsOperationResult::createFailedOperationResult(
                    [$shipment->getId()],
                    $operationDescription,
                    [DhlAdapterException::returnSenderAddressMissingCountry()->serializeToJsonApiError()],
                );
                $shipmentsOperationResultSet->addShipmentOperationResult($operationResult);

                continue;
            }

            try {
                $shipmentOrders = $this->shipmentFactory->createReturnShipmentOrdersForShipment(
                    $shipment->getShipmentBlueprint(),
                    $context,
                );
            } catch (DhlApiClientException $e) {
                $operationResult = ShipmentsOperationResult::createFailedOperationResultFromSource(
                    [$shipment->getId()],
                    $operationDescription,
                    self::ERROR_SOURCE_LABEL,
                    DhlCarrier::TECHNICAL_NAME,
                    [$e->serializeToJsonApiError()],
                );
                $shipmentsOperationResultSet->addShipmentOperationResult($operationResult);

                continue;
            } catch (DhlAdapterException | ShipmentException $e) {
                $operationResult = ShipmentsOperationResult::createFailedOperationResult(
                    [$shipment->getId()],
                    $operationDescription,
                    [$e->serializeToJsonApiError()],
                );
                $shipmentsOperationResultSet->addShipmentOperationResult($operationResult);

                continue;
            }

            try {
                $senderCountry = $shipment->getShipmentBlueprint()->getSenderAddress()->getCountry();
                $receiverId = $dhlConfig->getReturnReceiverId(
                    $senderCountry,
                    $this->getShopCountryName($senderCountry, $context),
                );
            } catch (ConfigException $e) {
                $operationResult = ShipmentsOperationResult::createFailedOperationResult(
                    [$shipment->getId()],
                    $operationDescription,
                    [$e->serializeToJsonApiError()],
                );
                $shipmentsOperationResultSet->addShipmentOperationResult($operationResult);

                continue;
            }

            foreach ($shipmentOrders as $parcelIndex => $shipmentOrder) {
                $parcelOperationDescription = ShipmentsOperationDescription::createLabels(
                    $shipment->getShipmentBlueprint(),
                    $shipment->getIsReturnShipment(),
                    $parcelIndex + 1,
                );
                $shipmentOrder->setReceiverId($receiverId);
                try {
                    $request = new CreateReturnLabelRequest(
                        $shipmentOrder,
                        (new DhlShipmentConfig($shipment->getShipmentBlueprint()->getShipmentConfig()))->getReturnLabelType(),
                    );
                    $response = $parcelDeReturnApiClient->send($request);
                } catch (DhlApiClientException $e) {
                    $operationResult = ShipmentsOperationResult::createFailedOperationResultFromSource(
                        [$shipment->getId()],
                        $parcelOperationDescription,
                        self::ERROR_SOURCE_LABEL,
                        DhlCarrier::TECHNICAL_NAME,
                        [$e->serializeToJsonApiError()],
                    );
                    $shipmentsOperationResultSet->addShipmentOperationResult($operationResult);

                    continue;
                } catch (DhlAdapterException $e) {
                    $operationResult = ShipmentsOperationResult::createFailedOperationResult(
                        [$shipment->getId()],
                        $parcelOperationDescription,
                        [$e->serializeToJsonApiError()],
                    );
                    $shipmentsOperationResultSet->addShipmentOperationResult($operationResult);

                    continue;
                }

                $this->dhlResponseProcessor->processCreateReturnShipmentOrderResponse(
                    $response,
                    $shipment->getId(),
                    $shipmentOrder->getParcel()->getCustomerReference(),
                    $context,
                );
                $shipmentsOperationResultSet->addShipmentOperationResult(
                    ShipmentsOperationResult::createSuccessfulOperationResult(
                        [$shipment->getId()],
                        $parcelOperationDescription,
                    ),
                );
            }
        }

        return $shipmentsOperationResultSet;
    }

    /**
     * @param array<string, mixed> $shipmentConfig
     */
    public function enableCashOnDeliveryInShipmentConfig(array &$shipmentConfig, MoneyValue $amount): void
    {
        $shipmentConfig['codAmount'] = $amount->getValue();

        $shipmentConfig['codEnabled'] = true;
    }

    /**
     * @param array<string, mixed> $shipmentConfig
     */
    public function isCashOnDeliveryEnabledInShipmentConfig(array $shipmentConfig): bool
    {
        return $shipmentConfig['codEnabled'] ?? false;
    }

    /**
     * @return list<PageFormat>
     */
    public function getPageFormats(): array
    {
        return DhlLabelSize::getSupportedPageFormats();
    }

    public function verifyReceiverAddress(
        ShipmentBlueprint $shipmentBlueprint,
        Config $carrierConfig,
        Context $context,
    ): ImmutableCollection {
        return $this->addressVerifier->verifyReceiverAddress($shipmentBlueprint, new DhlConfig($carrierConfig), $context);
    }

    public function validateCredentials(Config $carrierConfig, Context $context): CredentialsValidationResult
    {
        return $this->credentialsValidator->validateCredentials($carrierConfig, $context);
    }

    public function executeConfigurationAction(string $actionName, Config $carrierConfig, Context $context): array
    {
        return match ($actionName) {
            DhlCarrierConfigurationDescription::ACTION_FETCH_CONTRACT_DATA => $this->contractDataImporter->importContractData($carrierConfig, $context),
            DhlCarrierConfigurationDescription::ACTION_FETCH_RETURN_RECEIVERS => $this->contractDataImporter->importReturnReceivers($carrierConfig, $context),
            default => throw ConfigException::configurationActionNotSupported(DhlCarrier::TECHNICAL_NAME, $actionName),
        };
    }

    // DHL answers a date without manifested shipments with its status 216 "Shipment not found".
    private function isNoManifestError(DhlApiClientException $exception): bool
    {
        $previous = $exception->getPrevious();
        if (!$previous instanceof BadResponseException) {
            return false;
        }
        try {
            $responseBody = Json::decodeToObject((string) $previous->getResponse()->getBody());
        } catch (JsonException) {
            return false;
        }

        return ($responseBody->status ?? null) === 216 || ($responseBody->statusCode ?? null) === 216;
    }

    public function generateEndOfDayReport(
        DateTimeImmutable $fromDate,
        DateTimeImmutable $toDate,
        Context $context,
    ): EndOfDayReportResult {
        $dhlConfig = new DhlConfig($this->configService->getConfigForSalesChannel(DhlConfig::CONFIG_DOMAIN, null));
        try {
            $dhlParcelApiClientConfig = $dhlConfig->getDhlParcelApiClientConfig(DhlParcelDeSubSystem::Parcels);
        } catch (ConfigException $exception) {
            throw EndOfDayReportException::carrierCredentialsMissing(DhlCarrier::TECHNICAL_NAME, $exception);
        }
        $dhlParcelDeApiClient = $this->dhlParcelApiClientFactory->createParcelApiClient(
            $dhlParcelApiClientConfig,
            DhlParcelDeSubSystem::Parcels,
            $context,
        );

        $confirmedShipmentNumbers = [];
        $errors = [];
        $pdfs = [];
        $today = $this->clock->now()->setTimezone(new DateTimeZone(Shipment::SHIP_DATE_TIMEZONE))->format('Y-m-d');
        $days = new DatePeriod($fromDate->setTime(0, 0), new DateInterval('P1D'), $toDate->setTime(0, 0)->modify('+1 day'));
        foreach ($days as $day) {
            foreach ($dhlConfig->getBillingInformation()->getShippingBillingNumbers() as $billingNumber) {
                // DHL closes out earlier days on its own, so only today's open shipments are handed over here.
                if ($day->format('Y-m-d') === $today) {
                    try {
                        $closeOutResponse = $dhlParcelDeApiClient->send(new CloseOutShipmentsRequest($billingNumber));
                        // DHL answers HTTP 207 with the status of each shipment when only some of them could be closed out.
                        $closeOut = Json::decodeToObject((string) $closeOutResponse->getBody());
                        foreach ($closeOut->items ?? [] as $item) {
                            if ($item->sstatus->status !== 200) {
                                $errors[] = sprintf(
                                    'Failed to close out the DHL shipment \'%s\' of billing number \'%s\': %s',
                                    $item->shipmentNo ?? '',
                                    $billingNumber,
                                    $item->sstatus->detail ?? $item->sstatus->title,
                                );
                            }
                        }
                    } catch (DhlApiClientException $exception) {
                        $errors[] = sprintf(
                            'Failed to close out the DHL shipments of billing number \'%s\': %s',
                            $billingNumber,
                            $exception->getMessage(),
                        );
                    }
                }
                try {
                    $response = $dhlParcelDeApiClient->send(
                        new GetManifestRequest(DateTimeImmutable::createFromInterface($day), $billingNumber),
                    );
                } catch (DhlApiClientException $exception) {
                    if ($this->isNoManifestError($exception)) {
                        continue;
                    }
                    $errors[] = sprintf(
                        'Failed to fetch the DHL manifest of billing number \'%s\' for \'%s\': %s',
                        $billingNumber,
                        $day->format('Y-m-d'),
                        $exception->getMessage(),
                    );

                    continue;
                }

                $manifest = Json::decodeToObject((string) $response->getBody());
                foreach ($manifest->items ?? [] as $item) {
                    $confirmedShipmentNumbers[] = $item->shipmentNo;
                }
                foreach (array_values($manifest->manifest ?? []) as $index => $manifestDocument) {
                    $pdfs[] = new EndOfDayReportPdf(
                        fileName: sprintf('dhl-manifest-%s-%s-%d.pdf', $day->format('Y-m-d'), $billingNumber, $index + 1),
                        contents: base64_decode($manifestDocument->b64),
                    );
                }
            }
        }

        return new EndOfDayReportResult(
            confirmedShipmentNumbers: $confirmedShipmentNumbers,
            errors: $errors,
            pdfs: $pdfs,
        );
    }

    /**
     * DHL rejects a request with more than 30 shipments, and every Pickware shipment sends one per parcel.
     *
     * @param array<string, list<Shipment>> $pickwareShipmentToDhlShipmentsMapping
     * @return list<array<string, list<Shipment>>>
     */
    private function chunkByDhlShipmentCount(array $pickwareShipmentToDhlShipmentsMapping): array
    {
        $chunks = [];
        $currentChunk = [];
        $currentChunkSize = 0;
        foreach ($pickwareShipmentToDhlShipmentsMapping as $pickwareShipmentId => $dhlShipments) {
            if ($currentChunk !== [] && $currentChunkSize + count($dhlShipments) > self::MAX_SHIPMENTS_PER_REQUEST) {
                $chunks[] = $currentChunk;
                $currentChunk = [];
                $currentChunkSize = 0;
            }
            $currentChunk[$pickwareShipmentId] = $dhlShipments;
            $currentChunkSize += count($dhlShipments);
        }
        if ($currentChunk !== []) {
            $chunks[] = $currentChunk;
        }

        return $chunks;
    }

    private function getShopCountryName(Country $country, Context $context): TranslatedText
    {
        $iso2Code = mb_strtoupper($country->getIso2Code());
        /** @var CountryEntity|null $shopCountry */
        $shopCountry = $this->entityManager->findBy(
            CountryDefinition::class,
            ['iso' => $iso2Code],
            $context,
            ['translations.language.locale'],
        )->first();
        if ($shopCountry === null) {
            return new TranslatedText(german: $iso2Code, english: $iso2Code);
        }

        $namesByLanguage = [];
        foreach ($shopCountry->getTranslations() ?? [] as $translation) {
            $localeCode = $translation->getLanguage()?->getLocale()?->getCode();
            $name = $translation->getName();
            if ($localeCode === null || $name === null) {
                continue;
            }
            $language = explode('-', $localeCode)[0];
            if (!isset($namesByLanguage[$language]) || in_array($localeCode, ['de-DE', 'en-GB'], true)) {
                $namesByLanguage[$language] = $name;
            }
        }
        $fallbackName = $shopCountry->getTranslated()['name'] ?? $iso2Code;

        return new TranslatedText(
            german: $namesByLanguage['de'] ?? $fallbackName,
            english: $namesByLanguage['en'] ?? $fallbackName,
        );
    }

    // DHL rejects a request whose shipments all fail with 400 and the messages of each shipment in the body.
    private function hasReceiverAddressError(DhlApiClientException $exception): bool
    {
        $previous = $exception->getPrevious();
        if (!$previous instanceof BadResponseException || $previous->getResponse()->getStatusCode() !== 400) {
            return false;
        }
        try {
            $responseBody = Json::decodeToObject((string) $previous->getResponse()->getBody());
        } catch (JsonException) {
            return false;
        }
        foreach ($responseBody->items ?? [] as $item) {
            foreach ($item->validationMessages ?? [] as $validationMessage) {
                if ($this->addressValidationMessageMapper->isReceiverAddressError($validationMessage)) {
                    return true;
                }
            }
        }

        return false;
    }
}
