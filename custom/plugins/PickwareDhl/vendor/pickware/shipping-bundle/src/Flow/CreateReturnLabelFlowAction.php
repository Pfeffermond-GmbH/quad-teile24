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
use Shopware\Core\Content\Flow\Dispatching\Action\FlowAction;
use Shopware\Core\Content\Flow\Dispatching\DelayableAction;
use Shopware\Core\Content\Flow\Dispatching\StorableFlow;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Event\OrderAware;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('flow.action', ['key' => self::ACTION_NAME])]
class CreateReturnLabelFlowAction extends FlowAction implements DelayableAction
{
    public const ACTION_NAME = 'action.pickware-shipping.create-return-label';

    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly CarrierAdapterRegistry $carrierAdapterRegistry,
        private readonly EntityManager $entityManager,
        private readonly LoggerInterface $logger,
    ) {}

    public static function getName(): string
    {
        return self::ACTION_NAME;
    }

    /**
     * @return array<int, string>
     */
    public function requirements(): array
    {
        return [OrderAware::class];
    }

    public function handleFlow(StorableFlow $flow): void
    {
        if (!$flow->hasData(OrderAware::ORDER_ID)) {
            return;
        }

        $orderId = $flow->getData(OrderAware::ORDER_ID);
        $context = $flow->getContext();

        if ($this->orderHasActiveReturnShipment($orderId, $context)) {
            $this->logger->info(sprintf(
                'Skipping return label creation via flow action for order "%s": a non-cancelled return shipment already exists.',
                $orderId,
            ));

            return;
        }

        try {
            $blueprintResult = $this->shipmentService->createReturnShipmentBlueprintForOrder(
                $orderId,
                ShipmentBlueprintCreationConfiguration::makeDefault(),
                $context,
            );

            $blueprint = $blueprintResult->shipmentBlueprint;
            $carrierTechnicalName = $blueprint->getCarrierTechnicalName();

            if ($carrierTechnicalName === null) {
                $this->logger->warning(sprintf(
                    'Skipping return label creation via flow action for order "%s": no carrier could be determined for the order\'s shipping method.',
                    $orderId,
                ));

                return;
            }

            if (!$this->carrierAdapterRegistry->hasReturnShipmentCapability($carrierTechnicalName)) {
                $this->logger->warning(sprintf(
                    'Skipping return label creation via flow action for order "%s": carrier "%s" does not support return shipment registration.',
                    $orderId,
                    $carrierTechnicalName,
                ));

                return;
            }

            $this->shipmentService->createReturnShipmentForOrder($blueprint, $orderId, $context);
        } catch (ShipmentException | ConfigException | CarrierAdapterException $exception) {
            // Swallow so subsequent flow actions still run; the flow builder has no error UX and the log carries diagnostics.
            $this->logger->error(
                sprintf(
                    'Failed to create return label via flow action for order "%s": %s',
                    $orderId,
                    $exception->getMessage(),
                ),
                ['exception' => $exception],
            );
        }
    }

    private function orderHasActiveReturnShipment(string $orderId, Context $context): bool
    {
        $criteria = (new Criteria())
            ->addFilter(new EqualsFilter('orders.id', $orderId))
            ->addFilter(new EqualsFilter('cancelled', false))
            ->addFilter(new EqualsFilter('isReturnShipment', true))
            ->setLimit(1);

        return $this->entityManager->findIdsBy(ShipmentDefinition::class, $criteria, $context) !== [];
    }
}
