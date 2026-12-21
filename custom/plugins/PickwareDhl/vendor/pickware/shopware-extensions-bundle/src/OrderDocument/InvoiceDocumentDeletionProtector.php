<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\ShopwareExtensionsBundle\OrderDocument;

use Pickware\DalBundle\EntityDeletionProtection\DeletionProtector;
use Pickware\DalBundle\EntityDeletionProtection\WriteConstraintViolationExceptionFactory;
use Pickware\DalBundle\EntityManager;
use Shopware\Core\Checkout\Document\DocumentDefinition;
use Shopware\Core\Checkout\Document\Renderer\InvoiceRenderer;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Write\Command\DeleteCommand;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\Framework\Validation\WriteConstraintViolationException;

class InvoiceDocumentDeletionProtector implements DeletionProtector
{
    public function __construct(
        private readonly EntityManager $entityManager,
    ) {}

    public function getEntityDefinitionEntityName(): string
    {
        return DocumentDefinition::ENTITY_NAME;
    }

    public function isDeletionProtected(DeleteCommand $command, Context $context): bool
    {
        if ($context->getVersionId() !== Defaults::LIVE_VERSION) {
            return false;
        }

        $documentId = Uuid::fromBytesToHex($command->getPrimaryKey()['id']);
        $criteria = (new Criteria([$documentId]))
            ->addFilter(new EqualsFilter('documentType.technicalName', InvoiceRenderer::TYPE))
            ->setLimit(1);

        $matchingDocumentIds = $this->entityManager->findIdsBy(
            DocumentDefinition::class,
            $criteria,
            $context,
        );

        return $matchingDocumentIds !== [];
    }

    public function getException(DeleteCommand $command, Context $context): WriteConstraintViolationException
    {
        return WriteConstraintViolationExceptionFactory::create('Invoices cannot be deleted.');
    }
}
