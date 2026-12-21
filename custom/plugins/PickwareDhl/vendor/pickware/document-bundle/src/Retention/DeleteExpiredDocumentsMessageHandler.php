<?php
/*
 * Copyright (c) Pickware GmbH. All rights reserved.
 * This file is part of software that is released under a proprietary license.
 * You must not copy, modify, distribute, make publicly available, or execute
 * its contents or parts thereof without express permission by the copyright
 * holder, unless otherwise permitted by law.
 */

declare(strict_types=1);

namespace Pickware\DocumentBundle\Retention;

use DateTimeZone;
use Pickware\DalBundle\EntityManager;
use Pickware\DocumentBundle\Document\Model\DocumentDefinition;
use Psr\Clock\ClockInterface;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\RangeFilter;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class DeleteExpiredDocumentsMessageHandler
{
    /** Every deletion also removes the file, so a run is capped and the next run continues with the rest. */
    private const MAX_DELETED_DOCUMENTS_PER_RUN = 100;

    public function __construct(
        private readonly DocumentRetentionPolicyRegistry $documentRetentionPolicyRegistry,
        private readonly EntityManager $entityManager,
        private readonly ClockInterface $clock,
    ) {}

    public function __invoke(DeleteExpiredDocumentsMessage $message): void
    {
        $context = Context::createDefaultContext();
        // The policies are read again, because the one the message was dispatched for may have been withdrawn since.
        foreach ($this->documentRetentionPolicyRegistry->getDocumentRetentionPolicies() as $documentRetentionPolicy) {
            if ($documentRetentionPolicy->getDocumentTypeTechnicalName() !== $message->getDocumentTypeTechnicalName()) {
                continue;
            }

            $expiredDocumentIds = $this->entityManager->findIdsBy(
                DocumentDefinition::class,
                (new Criteria())
                    ->addFilter(
                        new EqualsFilter('documentType.technicalName', $message->getDocumentTypeTechnicalName()),
                        new RangeFilter('createdAt', [
                            RangeFilter::LT => $this->clock->now()
                                ->setTimezone(new DateTimeZone('UTC'))
                                ->modify(sprintf('-%d days', $documentRetentionPolicy->getRetentionPeriodInDays()))
                                ->format(Defaults::STORAGE_DATE_TIME_FORMAT),
                        ]),
                    )
                    ->setLimit(self::MAX_DELETED_DOCUMENTS_PER_RUN),
                $context,
            );
            $this->entityManager->delete(DocumentDefinition::class, $expiredDocumentIds, $context);

            return;
        }
    }
}
