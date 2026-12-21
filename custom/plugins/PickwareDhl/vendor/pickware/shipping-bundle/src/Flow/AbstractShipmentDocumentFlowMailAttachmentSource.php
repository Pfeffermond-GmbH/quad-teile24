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
use Pickware\DocumentBundle\Document\Model\DocumentCollection;
use Pickware\DocumentBundle\Document\Model\DocumentDefinition;
use Pickware\DocumentBundle\FlowMail\FlowMailAttachment;
use Pickware\DocumentBundle\FlowMail\FlowMailAttachmentSource;
use Shopware\Core\Checkout\Order\OrderDefinition;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\MultiFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Sorting\FieldSorting;

abstract class AbstractShipmentDocumentFlowMailAttachmentSource implements FlowMailAttachmentSource
{
    public function __construct(
        private readonly EntityManager $entityManager,
    ) {}

    /**
     * The carriers' return label mail templates embed attachments by this name, so it must be stable per position.
     */
    abstract protected function getAttachmentFileName(string $orderNumber, int $position, ?string $mimeType): string;

    public function isAvailable(): bool
    {
        return true;
    }

    public function getAttachmentsOfOrder(string $orderId, Context $context): array
    {
        /** @var DocumentCollection $documents */
        $documents = $this->entityManager->findBy(
            DocumentDefinition::class,
            (new Criteria())
                ->addFilter(new EqualsFilter('documentType.technicalName', $this->getDocumentTypeTechnicalName()))
                ->addFilter(new MultiFilter(MultiFilter::CONNECTION_AND, [
                    new EqualsFilter('pickwareShippingShipments.orders.id', $orderId),
                    new EqualsFilter('pickwareShippingShipments.cancelled', false),
                ]))
                ->addSorting(new FieldSorting('createdAt'), new FieldSorting('id')),
            $context,
        );
        if ($documents->count() === 0) {
            return [];
        }
        /** @var OrderEntity $order */
        $order = $this->entityManager->getByPrimaryKey(OrderDefinition::class, $orderId, $context);

        $attachments = [];
        foreach (array_values($documents->getElements()) as $index => $document) {
            $attachments[] = new FlowMailAttachment(
                $document->getId(),
                $this->getAttachmentFileName($order->getOrderNumber(), $index + 1, $document->getMimeType()),
            );
        }

        return $attachments;
    }
}
