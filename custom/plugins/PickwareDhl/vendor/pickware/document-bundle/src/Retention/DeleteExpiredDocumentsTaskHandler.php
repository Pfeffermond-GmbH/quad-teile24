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

use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsMessageHandler(handles: DeleteExpiredDocumentsTask::class)]
class DeleteExpiredDocumentsTaskHandler extends ScheduledTaskHandler
{
    public function __construct(
        private readonly DocumentRetentionPolicyRegistry $documentRetentionPolicyRegistry,
        #[Autowire(service: 'messenger.default_bus')]
        private readonly MessageBusInterface $messageBus,
        EntityRepository $scheduledTaskRepository,
        LoggerInterface $logger,
    ) {
        parent::__construct($scheduledTaskRepository, $logger);
    }

    public function run(): void
    {
        // Every document type gets a message of its own, so that a slow or failing one does not hold up the others.
        foreach ($this->documentRetentionPolicyRegistry->getDocumentRetentionPolicies() as $documentRetentionPolicy) {
            $this->messageBus->dispatch(
                new DeleteExpiredDocumentsMessage($documentRetentionPolicy->getDocumentTypeTechnicalName()),
            );
        }
    }
}
