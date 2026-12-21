<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShippingBundle\Shipment\GraphQl\Mutation;

use Pickware\DalBundle\EntityManager;
use Pickware\GraphqlBundle\AccessScope\RequiresGraphQLAccessScopes;
use Pickware\GraphqlBundle\Error\EntityNotFoundException;
use Pickware\GraphqlBundle\Error\GraphQLValidationException;
use Pickware\GraphqlBundle\Mutation\Input\GraphQLId;
use Pickware\GraphqlBundle\Mutation\MutationController;
use Pickware\GraphqlBundle\Schema\Documentation\GraphQLDescription;
use Pickware\HttpUtils\JsonApi\JsonApiError;
use Pickware\ShippingBundle\Shipment\GraphQl\AccessScope\ShippingLabelsAccessScope;
use Pickware\ShippingBundle\Shipment\Model\ShipmentDefinition;
use Pickware\ShippingBundle\Shipment\Model\ShipmentEntity;
use Pickware\ShippingBundle\Shipment\ShipmentBlueprintCreationConfiguration;
use Pickware\ShippingBundle\Shipment\ShipmentService;
use Shopware\Core\Checkout\Order\OrderDefinition;
use Shopware\Core\Framework\Context;
use TheCodingMachine\GraphQLite\Annotations\Cost;
use TheCodingMachine\GraphQLite\Annotations\Mutation;

final class ShippingLabelMutationController implements MutationController
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly EntityManager $entityManager,
    ) {}

    #[Mutation(name: 'createReturnLabel', description: 'Creates a return label for all items of an order with the carrier of the order\'s shipping method, and returns it with its tracking codes and the download URLs of its documents. Send the label separately when the customer needs it. Every call creates another return label, so read the return labels the order already has first if one is enough. The carrier and the shop\'s shipping configuration can reject the label, e.g. for an incomplete address; the error then carries their reason.')]
    #[RequiresGraphQLAccessScopes([ShippingLabelsAccessScope::class])]
    #[Cost(complexity: 100)]
    public function createReturnLabel(
        #[GraphQLId]
        #[GraphQLDescription('ID of the order to create the return label for.')]
        string $orderId,
        #[GraphQLId]
        #[GraphQLDescription('ID of the shipping method whose carrier and configuration are used for the return label. Defaults to the shipping method of the order.')]
        ?string $shippingMethodId,
        Context $context,
    ): ShipmentEntity {
        if ($this->entityManager->findByPrimaryKey(OrderDefinition::class, $orderId, $context) === null) {
            throw new EntityNotFoundException(sprintf('Order \'%s\' was not found.', $orderId));
        }

        $configuration = ShipmentBlueprintCreationConfiguration::makeDefault();
        $configuration->setShippingMethodId($shippingMethodId);
        $blueprintResult = $this->shipmentService->createReturnShipmentBlueprintForOrder($orderId, $configuration, $context);
        $operationResultSet = $this->shipmentService->createReturnShipmentForOrder(
            $blueprintResult->shipmentBlueprint,
            $orderId,
            $context,
        );

        $shipmentIds = $operationResultSet->getSuccessfullyOrPartlySuccessfullyProcessedShipmentIds();
        if ($shipmentIds === []) {
            $reasons = [];
            foreach ($operationResultSet->getShipmentsOperationResults() as $operationResult) {
                $errorTexts = array_values(array_filter(array_map(
                    fn(JsonApiError $error): ?string => array_values(array_filter([$error->getDetail(), $error->getTitle()]))[0] ?? null,
                    $operationResult->getErrors() ?? [],
                )));
                array_push($reasons, ...($errorTexts === [] ? [$operationResult->getDescription()] : $errorTexts));
            }
            $reasons = array_filter($reasons);

            throw new GraphQLValidationException(sprintf(
                'The carrier did not create a return label for order \'%s\'. Because: %s',
                $orderId,
                implode(' ', $reasons),
            ));
        }

        $shipmentId = $shipmentIds[0];

        /** @var ShipmentEntity $shipment */
        $shipment = $this->entityManager->getByPrimaryKey(
            ShipmentDefinition::class,
            $shipmentId,
            $context,
            [
                'trackingCodes',
                'documents',
            ],
        );

        return $shipment;
    }
}
