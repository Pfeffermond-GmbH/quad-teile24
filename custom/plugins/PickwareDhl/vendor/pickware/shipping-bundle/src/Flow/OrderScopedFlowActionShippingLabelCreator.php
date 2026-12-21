<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Flow;

use Pickware\DalBundle\EntityManager;
use Pickware\ShippingBundle\Carrier\CarrierAdapterException;
use Pickware\ShippingBundle\Carrier\CarrierAdapterRegistry;
use Pickware\ShippingBundle\Config\ConfigException;
use Pickware\ShippingBundle\Shipment\Model\ShipmentDefinition;
use Pickware\ShippingBundle\Shipment\ShipmentBlueprintCreationConfiguration;
use Pickware\ShippingBundle\Shipment\ShipmentException;
use Pickware\ShippingBundle\Shipment\ShipmentService;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;

class OrderScopedFlowActionShippingLabelCreator implements FlowActionShippingLabelCreator
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly CarrierAdapterRegistry $carrierAdapterRegistry,
        private readonly EntityManager $entityManager,
        private readonly LoggerInterface $logger,
    ) {}

    public function createShippingLabelsForOrder(string $orderId, Context $context): void
    {
        if ($this->orderHasActiveShipment($orderId, $context)) {
            $this->logger->info(sprintf(
                'Skipping shipment label creation for order "%s": a non-cancelled shipment already exists.',
                $orderId,
            ));

            return;
        }

        try {
            $blueprintResult = $this->shipmentService->createShipmentBlueprintForOrder(
                orderId: $orderId,
                shipmentBlueprintCreationConfiguration: ShipmentBlueprintCreationConfiguration::makeDefault(),
                productsInParcel: null,
                context: $context,
            );

            $blueprint = $blueprintResult->shipmentBlueprint;
            $carrierTechnicalName = $blueprint->getCarrierTechnicalName();

            if ($carrierTechnicalName === null) {
                $this->logger->warning(sprintf(
                    'Skipping shipment label creation for order "%s": no carrier could be determined for the order\'s shipping method.',
                    $orderId,
                ));

                return;
            }

            if (!$this->carrierAdapterRegistry->hasCarrierAdapter($carrierTechnicalName)) {
                $this->logger->warning(sprintf(
                    'Skipping shipment label creation for order "%s": carrier "%s" is not registered.',
                    $orderId,
                    $carrierTechnicalName,
                ));

                return;
            }

            $operationResultSet = $this->shipmentService->createShipmentForOrder($blueprint, $orderId, $context);
            foreach ($operationResultSet->getShipmentsOperationResults() as $operationResult) {
                if ($operationResult->isSuccessful()) {
                    continue;
                }

                // A failed operation is reported, not thrown, so without this the label creation fails silently.
                $this->logger->error(
                    sprintf(
                        'Failed to create shipment label for order "%s": %s',
                        $orderId,
                        $operationResult->getDescription(),
                    ),
                    ['errors' => $operationResult->getErrors()],
                );
            }
        } catch (ShipmentException | ConfigException | CarrierAdapterException $exception) {
            // Swallow so the calling process still runs: the caller has no error UX and the log carries the diagnostics.
            $this->logger->error(
                sprintf(
                    'Failed to create shipment label for order "%s": %s',
                    $orderId,
                    $exception->getMessage(),
                ),
                ['exception' => $exception],
            );
        }
    }

    private function orderHasActiveShipment(string $orderId, Context $context): bool
    {
        $criteria = (new Criteria())
            ->addFilter(new EqualsFilter('orders.id', $orderId))
            ->addFilter(new EqualsFilter('cancelled', false))
            ->addFilter(new EqualsFilter('isReturnShipment', false))
            ->setLimit(1);

        return $this->entityManager->findIdsBy(ShipmentDefinition::class, $criteria, $context) !== [];
    }
}
